<?php

namespace Tests\Forms\Connectors;

use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Statamic\Exceptions\InvalidRemoteUrlException;
use Statamic\Facades\Form;
use Statamic\Facades\Site;
use Statamic\Facades\User;
use Statamic\Forms\Connectors\Webhook;
use Statamic\Forms\Connectors\Webhooks\SendWebhook;
use Statamic\Support\RemoteUrlValidator;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

class WebhookConnectorTest extends TestCase
{
    use PreventSavingStacheItemsToDisk;

    public function setUp(): void
    {
        parent::setUp();

        $this->app->bind(RemoteUrlValidator::class, function () {
            return new RemoteUrlValidator(function ($host) {
                return match ($host) {
                    'example.com' => [['ip' => '93.184.216.34']],
                    'internal.test' => [['ip' => '10.0.0.5']],
                    default => [],
                };
            });
        });
    }

    #[Test]
    public function it_returns_a_job_per_webhook()
    {
        $form = tap(Form::make('test')->connections(['webhook' => [
            ['url' => 'https://example.com/first'],
            ['url' => 'https://example.com/second'],
        ]]))->save();

        $jobs = (new Webhook)->forForm($form)->finalized($form->makeSubmission());

        $this->assertCount(2, $jobs);
        $this->assertContainsOnlyInstancesOf(SendWebhook::class, $jobs);
        $this->assertEquals('https://example.com/first', $jobs[0]->config['url']);
        $this->assertEquals('https://example.com/second', $jobs[1]->config['url']);
    }

    #[Test]
    public function it_skips_disabled_webhooks()
    {
        $form = tap(Form::make('test')->connections(['webhook' => [
            ['url' => 'https://example.com/disabled', 'enabled' => false],
            ['url' => 'https://example.com/enabled', 'enabled' => true],
        ]]))->save();

        $jobs = array_values((new Webhook)->forForm($form)->finalized($form->makeSubmission()));

        $this->assertCount(1, $jobs);
        $this->assertEquals('https://example.com/enabled', $jobs[0]->config['url']);
    }

    #[Test]
    #[DataProvider('webhookConditionsProvider')]
    public function it_filters_webhooks_using_conditions(array $conditions, string $value, bool $shouldDispatch)
    {
        $form = tap(Form::make('test')->formFields([
            'fields' => [
                ['handle' => 'how_did_you_hear', 'field' => ['type' => 'text']],
            ],
        ])->connections(['webhook' => [
            ['url' => 'https://example.com/hook', 'conditions' => $conditions],
        ]]))->save();

        $submission = $form->makeSubmission()->data(['how_did_you_hear' => $value]);

        $this->assertCount($shouldDispatch ? 1 : 0, (new Webhook)->forForm($form)->finalized($submission));
    }

    public static function webhookConditionsProvider(): array
    {
        $conditions = [['field' => 'how_did_you_hear', 'operator' => 'equals', 'value' => 'friend', 'join' => 'and']];

        return [
            'no conditions' => [[], 'google', true],
            'matching conditions' => [$conditions, 'friend', true],
            'non-matching conditions' => [$conditions, 'google', false],
        ];
    }

    #[Test]
    #[DataProvider('validUrlProvider')]
    public function it_posts_the_form_and_submission_as_json(string $url)
    {
        Http::fake();

        $form = tap(Form::make('test')->formFields([
            'fields' => [
                ['handle' => 'name', 'field' => ['type' => 'text']],
            ],
        ]))->save();

        $submission = $form->makeSubmission()->data(['name' => 'Gandalf']);

        (new SendWebhook($submission, Site::default(), ['url' => $url]))->handle();

        Http::assertSent(fn (Request $request) => $request->url() === $url
            && $request->method() === 'POST'
            && $request->isJson()
            && $request['form'] === 'test'
            && $request['submission']['name'] === 'Gandalf'
            && $request['submission']['id'] === $submission->id());
    }

    public static function validUrlProvider(): array
    {
        return [
            'https' => ['https://example.com/hook'],
            'http' => ['http://example.com/hook'],
        ];
    }

    #[Test]
    public function it_posts_without_ssl_verification_when_disabled()
    {
        Http::fake();

        $form = tap(Form::make('test'))->save();

        (new SendWebhook($form->makeSubmission(), Site::default(), [
            'url' => 'https://example.com/hook',
            'verify_ssl' => false,
        ]))->handle();

        Http::assertSentCount(1);
    }

    #[Test]
    public function it_does_not_follow_redirects()
    {
        Http::fake([
            'example.com/*' => Http::response(null, 302, ['Location' => 'http://169.254.169.254/latest/meta-data']),
            '169.254.169.254/*' => Http::response('secret'),
        ]);

        $form = tap(Form::make('test'))->save();

        try {
            (new SendWebhook($form->makeSubmission(), Site::default(), ['url' => 'https://example.com/hook']))->handle();
        } catch (RequestException) {
        }

        Http::assertSentCount(1);
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '169.254.169.254'));
    }

    #[Test]
    #[DataProvider('internalUrlProvider')]
    public function it_does_not_send_to_internal_addresses(string $url)
    {
        Http::fake();

        $form = tap(Form::make('test'))->save();

        try {
            (new SendWebhook($form->makeSubmission(), Site::default(), ['url' => $url]))->handle();
            $this->fail('An InvalidRemoteUrlException should have been thrown.');
        } catch (InvalidRemoteUrlException) {
        }

        Http::assertNothingSent();
    }

    public static function internalUrlProvider(): array
    {
        return [
            'metadata ip' => ['http://169.254.169.254/latest/meta-data'],
            'loopback ip' => ['http://127.0.0.1:8080/hook'],
            'localhost' => ['http://localhost:8080/hook'],
            'hostname resolving to a private ip' => ['https://internal.test/hook'],
            'credentials with an internal host' => ['https://user:pass@internal.test/hook'],
        ];
    }

    #[Test]
    public function it_sends_to_urls_with_credentials()
    {
        $options = null;

        Http::fake(function ($request, $requestOptions) use (&$options) {
            $options = $requestOptions;

            return Http::response();
        });

        $form = tap(Form::make('test'))->save();

        (new SendWebhook($form->makeSubmission(), Site::default(), ['url' => 'https://user:pass@example.com/hook']))->handle();

        Http::assertSentCount(1);
        $this->assertSame(['example.com:443:93.184.216.34'], $options['curl'][CURLOPT_RESOLVE]);
    }

    #[Test]
    public function it_refuses_to_send_when_the_connection_cant_be_pinned()
    {
        Http::fake();

        $form = tap(Form::make('test'))->save();

        $job = new class($form->makeSubmission(), Site::default(), ['url' => 'https://example.com/hook']) extends SendWebhook
        {
            protected function supportsConnectionPinning(): bool
            {
                return false;
            }
        };

        try {
            $job->handle();
            $this->fail('A RuntimeException should have been thrown.');
        } catch (RuntimeException $e) {
            $this->assertEquals('The curl PHP extension is required to send webhooks.', $e->getMessage());
        }

        Http::assertNothingSent();
    }

    #[Test]
    public function it_pins_the_request_to_the_validated_ips()
    {
        $options = null;

        Http::fake(function ($request, $requestOptions) use (&$options) {
            $options = $requestOptions;

            return Http::response();
        });

        $form = tap(Form::make('test'))->save();

        (new SendWebhook($form->makeSubmission(), Site::default(), ['url' => 'https://example.com:8443/hook']))->handle();

        $this->assertSame(['example.com:8443:93.184.216.34'], $options['curl'][CURLOPT_RESOLVE]);
    }

    #[Test]
    public function it_pins_the_request_to_an_ipv6_literal_host()
    {
        $options = null;

        Http::fake(function ($request, $requestOptions) use (&$options) {
            $options = $requestOptions;

            return Http::response();
        });

        $form = tap(Form::make('test'))->save();

        (new SendWebhook($form->makeSubmission(), Site::default(), ['url' => 'http://[2606:4700::1111]:8080/hook']))->handle();

        $this->assertSame(['[2606:4700::1111]:8080:2606:4700::1111'], $options['curl'][CURLOPT_RESOLVE]);
    }

    #[Test]
    public function it_skips_validation_and_pinning_on_local()
    {
        $this->app['env'] = 'local';

        $options = null;

        Http::fake(function ($request, $requestOptions) use (&$options) {
            $options = $requestOptions;

            return Http::response();
        });

        $form = tap(Form::make('test'))->save();

        (new SendWebhook($form->makeSubmission(), Site::default(), ['url' => 'http://localhost:8080/hook']))->handle();

        Http::assertSentCount(1);
        $this->assertArrayNotHasKey(CURLOPT_RESOLVE, $options['curl'] ?? []);
    }

    #[Test]
    public function it_throws_when_the_response_is_a_redirect()
    {
        Http::fake(['*' => Http::response(null, 302, ['Location' => 'https://example.com/elsewhere'])]);

        $form = tap(Form::make('test'))->save();

        $this->expectException(RequestException::class);

        (new SendWebhook($form->makeSubmission(), Site::default(), ['url' => 'https://example.com/hook']))->handle();
    }

    #[Test]
    public function it_throws_when_the_response_is_unsuccessful()
    {
        Http::fake(['*' => Http::response(null, 500)]);

        $form = tap(Form::make('test'))->save();

        $this->expectException(RequestException::class);

        (new SendWebhook($form->makeSubmission(), Site::default(), ['url' => 'https://example.com/hook']))->handle();
    }

    #[Test]
    #[DataProvider('invalidUrlProvider')]
    public function it_rejects_urls_without_an_http_scheme(?string $url)
    {
        Http::fake();

        $form = tap(Form::make('test'))->save();

        try {
            (new SendWebhook($form->makeSubmission(), Site::default(), ['url' => $url]))->handle();
            $this->fail('An InvalidArgumentException should have been thrown.');
        } catch (InvalidArgumentException) {
        }

        Http::assertNothingSent();
    }

    public static function invalidUrlProvider(): array
    {
        return [
            'ftp' => ['ftp://example.com/hook'],
            'file' => ['file:///etc/passwd'],
            'schemeless' => ['example.com/hook'],
            'missing url' => [null],
        ];
    }

    #[Test]
    #[DataProvider('webhookCountProvider')]
    public function it_counts_the_configured_webhooks(array $webhooks, int $count)
    {
        $form = tap(Form::make('test')->connections(['webhook' => $webhooks]))->save();

        $this->assertEquals($count, (new Webhook)->forForm($form)->count());
    }

    public static function webhookCountProvider(): array
    {
        return [
            'none configured' => [[], 0],
            'one configured' => [[['id' => 'one', 'url' => 'https://example.com/first']], 1],
            'two configured' => [[['id' => 'one', 'url' => 'https://example.com/first'], ['id' => 'two', 'url' => 'https://example.com/second']], 2],
        ];
    }

    #[Test]
    public function it_renders_the_vue_component()
    {
        $this->actingAs(tap(User::make()->makeSuper())->save());

        $form = tap(Form::make('test')->formFields([
            'fields' => [
                ['handle' => 'full_name', 'field' => ['type' => 'name']],
            ],
        ])->connections(['webhook' => [
            ['id' => 'one', 'url' => 'https://example.com/first'],
            ['id' => 'two', 'url' => 'https://example.com/second', 'verify_ssl' => false],
        ]]))->save();

        $component = (new Webhook)->forForm($form)->render()->toArray();

        $this->assertEquals('webhook-connector', $component['name']);
        $this->assertEquals(['blueprint', 'meta', 'defaults', 'examplePayload'], array_keys($component['props']));
        $this->assertEquals(['one', 'two'], array_keys($component['props']['meta']));
        $this->assertNull($component['props']['defaults']['values']['url']);
        $this->assertArrayHasKey('meta', $component['props']['defaults']);
    }

    #[Test]
    public function the_example_payload_uses_the_latest_submission()
    {
        $this->actingAs(tap(User::make()->makeSuper())->save());

        $form = tap(Form::make('test')->formFields([
            'fields' => [
                ['handle' => 'full_name', 'field' => ['type' => 'name']],
            ],
        ]))->save();

        $this->assertEquals([
            'form' => 'test',
            'submission' => ['id' => '…', 'date' => '…', 'full_name' => 'Jamie Schmidt'],
        ], $this->examplePayload($form));

        $submission = tap($form->makeSubmission()->data(['full_name' => 'Gandalf']))->save();

        $this->assertEquals([
            'form' => 'test',
            'submission' => ['id' => $submission->id(), 'date' => $submission->date()->toJson(), 'full_name' => 'Gandalf'],
        ], $this->examplePayload($form));

        tap($form->makeSubmission()->data(['full_name' => 'Saruman'])->asPartial())->save();

        $this->assertEquals('Gandalf', $this->examplePayload($form)['submission']['full_name']);
    }

    private function examplePayload($form): array
    {
        $payload = (new Webhook)->forForm($form)->render()->toArray()['props']['examplePayload'];

        $this->assertJson($payload);

        return json_decode($payload, true);
    }

    #[Test]
    public function it_pre_processes_webhook_configs()
    {
        $form = tap(Form::make('test')->connections(['webhook' => [
            [
                'id' => 'one',
                'url' => 'https://example.com/first',
                'conditions' => [['field' => 'name', 'operator' => 'equals', 'value' => 'Bob', 'join' => 'and']],
            ],
            ['id' => 'two', 'url' => 'https://example.com/second', 'verify_ssl' => false, 'enabled' => false],
        ]]))->save();

        $configs = (new Webhook)->setForm($form)->preProcess($form->connections()->get('webhook'));

        $this->assertEquals('one', $configs[0]['id']);
        $this->assertTrue($configs[0]['enabled']);
        $this->assertEquals('https://example.com/first', $configs[0]['url']);
        $this->assertTrue($configs[0]['verify_ssl']);
        $this->assertNotEmpty($configs[0]['conditions'][0]['_id']);
        $this->assertEquals('name', $configs[0]['conditions'][0]['field']);
        $this->assertEquals('Bob', $configs[0]['conditions'][0]['value']);
        $this->assertEquals('two', $configs[1]['id']);
        $this->assertFalse($configs[1]['enabled']);
        $this->assertEquals('https://example.com/second', $configs[1]['url']);
        $this->assertFalse($configs[1]['verify_ssl']);
        $this->assertEquals([], $configs[1]['conditions']);
    }

    #[Test]
    public function it_validates_webhook_configs()
    {
        $form = tap(Form::make('test'))->save();

        $validator = Validator::make([
            [
                'id' => 'abc',
                'url' => 'https://example.com/hook',
                'verify_ssl' => false,
                'enabled' => true,
                'conditions' => [['field' => 'name', 'operator' => 'equals', 'value' => 'Bob', 'join' => 'and']],
            ],
        ], (new Webhook)->setForm($form)->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_internal_urls_when_validating()
    {
        $form = tap(Form::make('test'))->save();

        foreach (['http://169.254.169.254/', 'http://localhost:8080/hook', 'https://internal.test/hook', 'https://unresolvable.test/hook'] as $url) {
            $validator = Validator::make([['url' => $url]], (new Webhook)->setForm($form)->rules());

            $this->assertTrue($validator->fails(), $url);
            $this->assertTrue($validator->errors()->has('0.url'), $url);
            $this->assertEquals('Webhooks must use a public address.', $validator->errors()->first('0.url'), $url);
        }
    }

    #[Test]
    public function it_allows_urls_with_credentials_when_validating()
    {
        $form = tap(Form::make('test'))->save();

        $validator = Validator::make([['url' => 'https://user:pass@example.com/hook']], (new Webhook)->setForm($form)->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_allows_internal_urls_when_validating_on_local()
    {
        $this->app['env'] = 'local';

        $form = tap(Form::make('test'))->save();

        $validator = Validator::make([['url' => 'http://localhost:8080/hook']], (new Webhook)->setForm($form)->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    #[DataProvider('invalidConfigs')]
    public function it_rejects_invalid_configs($configs, $errors)
    {
        $form = tap(Form::make('test'))->save();

        $validator = Validator::make($configs, (new Webhook)->setForm($form)->rules());

        $this->assertTrue($validator->fails());

        foreach ($errors as $key) {
            $this->assertTrue($validator->errors()->has($key));
        }
    }

    public static function invalidConfigs(): array
    {
        return [
            'config not an array' => [['nope'], ['0']],
            'config without a url' => [[['enabled' => true]], ['0.url']],
            'config with an invalid url' => [[['url' => 'not a url']], ['0.url']],
            'config with a non-http url' => [[['url' => 'ftp://example.com/hook']], ['0.url']],
            'config with a non-boolean verify_ssl' => [[['url' => 'https://example.com/hook', 'verify_ssl' => 'nope']], ['0.verify_ssl']],
            'config with a non-boolean enabled' => [[['url' => 'https://example.com/hook', 'enabled' => 'nope']], ['0.enabled']],
            'config with non-array conditions' => [[['url' => 'https://example.com/hook', 'conditions' => 'nope']], ['0.conditions']],
            'config with a non-array condition' => [[['url' => 'https://example.com/hook', 'conditions' => ['nope']]], ['0.conditions.0']],
        ];
    }

    #[Test]
    public function it_processes_webhook_configs()
    {
        $form = tap(Form::make('test'))->save();

        $this->assertEquals([
            ['id' => 'def', 'url' => 'https://example.com/updated', 'enabled' => false, 'conditions' => [
                ['field' => 'name', 'operator' => 'equals', 'value' => 'Bob', 'join' => 'and'],
            ]],
            ['id' => 'ghi', 'url' => 'http://localhost:5678/n8n', 'verify_ssl' => false],
            ['id' => 'jkl', 'url' => 'https://example.com/defaults'],
        ], (new Webhook)->setForm($form)->process([
            ['id' => 'def', 'url' => 'https://example.com/updated', 'enabled' => false, 'conditions' => [
                ['_id' => 'vue-row', 'field' => 'name', 'operator' => 'equals', 'value' => 'Bob', 'join' => 'and'],
            ]],
            ['id' => 'ghi', 'url' => 'http://localhost:5678/n8n', 'verify_ssl' => false],
            ['id' => 'jkl', 'url' => 'https://example.com/defaults', 'enabled' => true, 'verify_ssl' => true],
        ]));
    }

    #[Test]
    public function it_doesnt_persist_the_client_row_state()
    {
        $form = tap(Form::make('test'))->save();

        $this->assertEquals([
            ['id' => 'abc', 'url' => 'https://example.com/hook'],
        ], (new Webhook)->setForm($form)->process([
            ['_id' => 'vue-row', 'id' => 'abc', 'url' => 'https://example.com/hook'],
        ]));
    }

    #[Test]
    public function it_generates_an_id_for_configs_that_dont_have_one()
    {
        $form = tap(Form::make('test'))->save();

        $config = (new Webhook)->setForm($form)->process([['url' => 'https://example.com/hook']])[0];

        $this->assertNotEmpty($config['id']);
        $this->assertEquals('https://example.com/hook', $config['url']);
    }

    #[Test]
    public function it_removes_null_values_from_configs()
    {
        $form = tap(Form::make('test'))->save();

        $this->assertEquals([[
            'id' => 'abc',
            'url' => 'https://example.com/hook',
        ]], (new Webhook)->setForm($form)->process([[
            'id' => 'abc',
            'url' => 'https://example.com/hook',
            'enabled' => null,
        ]]));
    }
}

# Release Notes

## 6.45.0 (2026-12-18)

### What's new
- Add rich text mode to the Table fieldtype [#16241](https://github.com/statamic/cms/issues/16241) by @jackmcdade
- Upload files dropped onto a folder into that folder [#16252](https://github.com/statamic/cms/issues/16252) by @duncanmcclean

### What's fixed
- Return 404 when restoring a missing entry revision [#16218](https://github.com/statamic/cms/issues/16218) by @duncanmcclean
- Clear video thumbnails when reuploading or deleting an asset [#16246](https://github.com/statamic/cms/issues/16246) by @joshuablum
- Handle null in `StringUtilities::sanitizePhp()` [#16240](https://github.com/statamic/cms/issues/16240) by @kukanggg89
- Stop Bard erroring when it's removed while loading [#16214](https://github.com/statamic/cms/issues/16214) by @jaygeorge
- Exclude exception from nocache region context [#16209](https://github.com/statamic/cms/issues/16209) by @Boefjim
- Fix spaces being stripped around inline formatting in form fields [#16205](https://github.com/statamic/cms/issues/16205) by @SteveEdson
- Fix missing login route errors when CP authentication is disabled [#16235](https://github.com/statamic/cms/issues/16235) by @MohannadElemary
- Fix empty `aria-controls` attributes by bumping reka-ui to 2.12.0 [#16248](https://github.com/statamic/cms/issues/16248) by @duncanmcclean
- Put focus back in Bard and Code when fullscreen closes [#16247](https://github.com/statamic/cms/issues/16247) by @jaygeorge
- Put focus back in Markdown when fullscreen closes [#16236](https://github.com/statamic/cms/issues/16236) by @jaygeorge
- Keep password autofill inside the session expiry and confirmation modals [#16261](https://github.com/statamic/cms/issues/16261) by @jackmcdade
- Fix collection route and title format radios clashing [#16267](https://github.com/statamic/cms/issues/16267) by @duncanmcclean
- Fix taggable combobox adding the search text when selecting an option with enter [#16274](https://github.com/statamic/cms/issues/16274) by @duncanmcclean
- Move `RemoteUrlValidator` to `Statamic\Support` [#16269](https://github.com/statamic/cms/issues/16269) by @duncanmcclean
- Fix JSON encoding of fields with antlers enabled [#16272](https://github.com/statamic/cms/issues/16272) by @lazerg
- Resolve collection blueprints served from an addon namespace [#15881](https://github.com/statamic/cms/issues/15881) by @joshdaugherty
- Fix moved nav items reappearing after reordering children [#15198](https://github.com/statamic/cms/issues/15198) by @duncanmcclean
- Fix wrapped form fieldtypes sharing cached config fields [#16279](https://github.com/statamic/cms/issues/16279) by @jasonvarga
- Keep logic tree lines clear of fields and page buttons [#16282](https://github.com/statamic/cms/issues/16282) by @jaygeorge
- Fix validation of conditionally hidden field settings [#15927](https://github.com/statamic/cms/issues/15927) by @duncanmcclean
- Fix querying dictionary `label`, `value`, and `key` in GraphQL [#14809](https://github.com/statamic/cms/issues/14809) by @Skullsneeze
- French translations [#16237](https://github.com/statamic/cms/issues/16237) by @ebeauchamps
- Add Romanian translation [#16245](https://github.com/statamic/cms/issues/16245) by @ionutrusenL
- Bump actions/setup-node from 7.1.0 to 7.2.0 in the github-actions group [#16244](https://github.com/statamic/cms/issues/16244) by @dependabot
- Bump the npm_and_yarn group across 1 directory with 2 updates [#16275](https://github.com/statamic/cms/issues/16275) by @dependabot



## 6.44.3 (2026-12-10)

### What's fixed
- Forms 2: Stop long recipient lists breaking headers [#16156](https://github.com/statamic/cms/issues/16156) by @jaygeorge
- Forms 2: Fade long condition summaries [#16160](https://github.com/statamic/cms/issues/16160) by @jaygeorge
- Forms 2: Keep dragged field type buttons the same shape [#16162](https://github.com/statamic/cms/issues/16162) by @jaygeorge
- Forms 2: Stop the opinion scale overflowing narrow fields [#16165](https://github.com/statamic/cms/issues/16165) by @jaygeorge
- Forms 2: Centre the empty section and fit it to the screen [#16170](https://github.com/statamic/cms/issues/16170) by @jaygeorge
- Stop the Set Alt badge covering asset filenames [#16171](https://github.com/statamic/cms/issues/16171) by @jaygeorge
- Forms 2: Make the whole header tab clickable [#16172](https://github.com/statamic/cms/issues/16172) by @jaygeorge
- Forms 2: Collapse the header tabs when they don't fit [#16173](https://github.com/statamic/cms/issues/16173) by @jaygeorge
- Keep the asset picker on one row in narrow fields [#16175](https://github.com/statamic/cms/issues/16175) by @jaygeorge
- Put the pending folder message inside the drop zone [#16176](https://github.com/statamic/cms/issues/16176) by @jaygeorge
- Fit the global header on very narrow screens [#16177](https://github.com/statamic/cms/issues/16177) by @jaygeorge
- Avoid indexing form submissions when there's no partial submission [#16161](https://github.com/statamic/cms/issues/16161) by @duncanmcclean
- Skip the terms lookup in listings when nothing is selected [#16169](https://github.com/statamic/cms/issues/16169) by @SteveEdson
- Fix deleting directories with a dot in their name [#16164](https://github.com/statamic/cms/issues/16164) by @wake-up-jelle
- Show the source field's label in the slug regenerate tooltip [#16087](https://github.com/statamic/cms/issues/16087) by @duncanmcclean
- Forms 2: Open page logic from the logic tree [#16142](https://github.com/statamic/cms/issues/16142) by @jaygeorge
- Fix pluralisation in form summary response count and toggle insight [#16143](https://github.com/statamic/cms/issues/16143) by @duncanmcclean
- Truncate long values in compact array fields [#16191](https://github.com/statamic/cms/issues/16191) by @jaygeorge
- Fix sticky toolbars and headers being cut off at the top [#16199](https://github.com/statamic/cms/issues/16199) by @jaygeorge
- Stop sticky toolbars overlapping in Grids and stacks [#16200](https://github.com/statamic/cms/issues/16200) by @jaygeorge
- Stop large asset grids freezing the browser [#16193](https://github.com/statamic/cms/issues/16193) by @jaygeorge
- Show marketplace errors when publishing a theme fails [#16194](https://github.com/statamic/cms/issues/16194) by @duncanmcclean
- Keep sticky Grid headers above their rows [#16202](https://github.com/statamic/cms/issues/16202) by @jaygeorge
- Stick Grid row toolbars under the real header height [#16206](https://github.com/statamic/cms/issues/16206) by @jaygeorge
- Fix unreadable licensing utility warnings in dark mode [#16208](https://github.com/statamic/cms/issues/16208) by @duncanmcclean
- Stick nested toolbars under the real Bard toolbar height [#16211](https://github.com/statamic/cms/issues/16211) by @jaygeorge
- Stop sets spilling out of narrow Grid columns [#16213](https://github.com/statamic/cms/issues/16213) by @jaygeorge
- Keep the character counter under sticky Grid headers [#16216](https://github.com/statamic/cms/issues/16216) by @jaygeorge
- Stack a Grid whose table doesn't fit [#16217](https://github.com/statamic/cms/issues/16217) by @jaygeorge
- Limit Files field upload extensions to the allowed list [#16230](https://github.com/statamic/cms/issues/16230) by @jasonvarga
- Don't statically cache pages with flashed session data [#16227](https://github.com/statamic/cms/issues/16227) by @jasonvarga
- Only show published pages in GraphQL trees [#16224](https://github.com/statamic/cms/issues/16224) by @jasonvarga
- Render toast messages as plain text [#16225](https://github.com/statamic/cms/issues/16225) by @jasonvarga
- Authorize GraphQL entry filters before querying [#16228](https://github.com/statamic/cms/issues/16228) by @jasonvarga
- Treat two-argument where clauses as equality [#16222](https://github.com/statamic/cms/issues/16222) by @jasonvarga
- Harden env and config placeholders [#16221](https://github.com/statamic/cms/issues/16221) by @jasonvarga
- Apply guarded variables to bracket and interpolated access [#16229](https://github.com/statamic/cms/issues/16229) by @jasonvarga
- Require an elevated session for user groups and stricter session confirmation [#16226](https://github.com/statamic/cms/issues/16226) by @jasonvarga
- Only load partials from the partials directory in the partial modifier [#16223](https://github.com/statamic/cms/issues/16223) by @jasonvarga
- Only crop assets that contain raster image data [#16219](https://github.com/statamic/cms/issues/16219) by @jasonvarga
- Require edit permission to overwrite assets when uploading [#16220](https://github.com/statamic/cms/issues/16220) by @jasonvarga
- French translations [#16174](https://github.com/statamic/cms/issues/16174) by @ebeauchamps
- French translations [#16181](https://github.com/statamic/cms/issues/16181) by @ebeauchamps
- German translations [#16060](https://github.com/statamic/cms/issues/16060) by @mikewink
- Bump the npm_and_yarn group across 1 directory with 2 updates [#16182](https://github.com/statamic/cms/issues/16182) by @dependabot



## 6.44.2 (2026-12-02)

### What's fixed
- Optically align content in pill chips and badges [#16104](https://github.com/statamic/cms/issues/16104) by @jaygeorge
- Forms 2: Show the fieldtype above the name in the inspector sidebar [#16107](https://github.com/statamic/cms/issues/16107) by @jaygeorge
- Forms 2: Stop lowercasing logic rule summaries, and line up their badges in Safari [#16122](https://github.com/statamic/cms/issues/16122) by @jaygeorge
- Render the Control Panel page title in the head [#16101](https://github.com/statamic/cms/issues/16101) by @jaygeorge
- Forms 2: Add missing placeholder instructions to the dictionary field [#16124](https://github.com/statamic/cms/issues/16124) by @lazerg
- Forms 2: Pass the currency code to the currency field [#16126](https://github.com/statamic/cms/issues/16126) by @jasonbaciulis
- Forms 2: Stop lowercasing connection summaries and line up their badges in Safari [#16133](https://github.com/statamic/cms/issues/16133) by @jaygeorge
- Use "Next Page" as the default next button label [#16128](https://github.com/statamic/cms/issues/16128) by @duncanmcclean
- Add multiple option to form Dictionary fieldtype [#16132](https://github.com/statamic/cms/issues/16132) by @duncanmcclean
- Fix card panel subheadings splitting into columns [#16135](https://github.com/statamic/cms/issues/16135) by @duncanmcclean
- Localize hardcoded set picker and GraphiQL strings [#16137](https://github.com/statamic/cms/issues/16137) by @duncanmcclean
- Include ellipses in translatable strings [#16138](https://github.com/statamic/cms/issues/16138) by @duncanmcclean
- Forms 2: Show condition fields as a pill in summaries [#16139](https://github.com/statamic/cms/issues/16139) by @jaygeorge
- Restore sidebar animation on keyboard toggle [#16125](https://github.com/statamic/cms/issues/16125) by @jackmcdade
- Make the icon picker's remove option easier to find [#16149](https://github.com/statamic/cms/issues/16149) by @jaygeorge
- Tighten the icon picker grid on wide screens [#16150](https://github.com/statamic/cms/issues/16150) by @jaygeorge
- Improve icon and text alignment for alerts [#16151](https://github.com/statamic/cms/issues/16151) by @jaygeorge
- Forms 2: Improve the field actions' backing decoration [#16153](https://github.com/statamic/cms/issues/16153) by @jaygeorge
- Forms 2: Show no icon on banners without one [#16148](https://github.com/statamic/cms/issues/16148) by @jaygeorge
- Forms 2: Stop clicking between pages counting as an unsaved change [#16147](https://github.com/statamic/cms/issues/16147) by @jaygeorge
- Format form summary counts and percentages with the formatting locale [#16144](https://github.com/statamic/cms/issues/16144) by @duncanmcclean
- Hide condition controls when always showing or hiding a field [#16136](https://github.com/statamic/cms/issues/16136) by @duncanmcclean
- Show option labels in form builder condition summaries [#16131](https://github.com/statamic/cms/issues/16131) by @duncanmcclean
- Fix options table labels on Radio and Multi Choice fields [#16130](https://github.com/statamic/cms/issues/16130) by @duncanmcclean
- Fix 0 being translated as "404" in the Control Panel on Laravel 12 [#16129](https://github.com/statamic/cms/issues/16129) by @duncanmcclean
- Associate radio and checkbox group labels with ui/Field [#16127](https://github.com/statamic/cms/issues/16127) by @duncanmcclean
- Fix `is_parent` on nav links to the site root with an anchor [#16067](https://github.com/statamic/cms/issues/16067) by @duncanmcclean
- Reset the Stache store's file items at the start of a warm [#16024](https://github.com/statamic/cms/issues/16024) by @joshdaugherty
- Paginate and search the user groups listing [#16106](https://github.com/statamic/cms/issues/16106) by @charlietennant
- French translations [#16099](https://github.com/statamic/cms/issues/16099) by @ebeauchamps
- Bump the github-actions group with 2 updates [#16100](https://github.com/statamic/cms/issues/16100) by @dependabot



## 6.44.1 (2026-11-27)

### What's fixed
- Forms 2: Match form builder category headings to custom CP themes [#16036](https://github.com/statamic/cms/issues/16036) by @jaygeorge
- Forms 2: Use the tooltip prop on toggle items [#15999](https://github.com/statamic/cms/issues/15999) by @duncanmcclean
- Show duplicate form action when Forms Pro is installed [#16037](https://github.com/statamic/cms/issues/16037) by @duncanmcclean
- Hide collection command palette actions without permission [#16018](https://github.com/statamic/cms/issues/16018) by @lazerg
- Fit date and time fields in narrow columns [#16055](https://github.com/statamic/cms/issues/16055) by @jaygeorge
- Forms 2: Stop short page names getting cut off in the logic tree [#16059](https://github.com/statamic/cms/issues/16059) by @jaygeorge
- Forms 2: Centre badge and picker text in form logic and connections [#16068](https://github.com/statamic/cms/issues/16068) by @jaygeorge
- Resize elastic textareas when fonts finish loading [#16042](https://github.com/statamic/cms/issues/16042) by @duncanmcclean
- Stop long validation rules overlapping in the Rules dropdown [#16078](https://github.com/statamic/cms/issues/16078) by @jaygeorge
- Forms 2: Stop the field inspector losing logic and validation rules [#16079](https://github.com/statamic/cms/issues/16079) by @jaygeorge
- Remove duplicate Save button on form configure page [#16077](https://github.com/statamic/cms/issues/16077) by @duncanmcclean
- Forms 2: Preserve the fake flag when replacing submission data [#16003](https://github.com/statamic/cms/issues/16003) by @duncanmcclean
- Don't offer group fields as email recipients [#16043](https://github.com/statamic/cms/issues/16043) by @duncanmcclean
- Forms 2: Fix submit button label not persisting [#16056](https://github.com/statamic/cms/issues/16056) by @duncanmcclean
- Fix field inspector not loading on form logic page [#16038](https://github.com/statamic/cms/issues/16038) by @duncanmcclean
- Forms 2: Resolve Image Choice images from the configured container [#16007](https://github.com/statamic/cms/issues/16007) by @duncanmcclean
- Fix form fields named "title" breaking the form's title in the CP [#16061](https://github.com/statamic/cms/issues/16061) by @jasonbaciulis
- Fix Opinion Scale max, example value and selected answer in the CP [#16046](https://github.com/statamic/cms/issues/16046) by @duncanmcclean
- Fix Image Choice fieldtype when the `assets` container doesn't exist [#16039](https://github.com/statamic/cms/issues/16039) by @duncanmcclean
- Show a placeholder for empty paragraphs in the form builder [#16072](https://github.com/statamic/cms/issues/16072) by @duncanmcclean
- Remove linked field overrides when values are reverted [#16041](https://github.com/statamic/cms/issues/16041) by @duncanmcclean
- Fix dropdown previews inside groups in the forms builder [#16040](https://github.com/statamic/cms/issues/16040) by @duncanmcclean
- Forms 2: Match the form tabs bar to custom CP themes [#16081](https://github.com/statamic/cms/issues/16081) by @jaygeorge
- Fix form submissions with an empty upload field that has file size rules [#16026](https://github.com/statamic/cms/issues/16026) by @el-schneider
- Fix scroll area keeping the height of the previous page in Safari [#16051](https://github.com/statamic/cms/issues/16051) by @duncanmcclean
- Allow conditionally required connector fields [#16076](https://github.com/statamic/cms/issues/16076) by @duncanmcclean
- Fix star rating outlines not showing in Safari & Firefox [#16050](https://github.com/statamic/cms/issues/16050) by @duncanmcclean
- Hide unique value validation rules in the form builder [#16080](https://github.com/statamic/cms/issues/16080) by @duncanmcclean
- Stop the root page icon being an empty Tab stop [#16092](https://github.com/statamic/cms/issues/16092) by @jaygeorge
- Stop long fieldtype labels widening the form builder sidebar [#16097](https://github.com/statamic/cms/issues/16097) by @jaygeorge
- Stop the field logic dropdown wrapping longer options [#16094](https://github.com/statamic/cms/issues/16094) by @jaygeorge
- Stop a global header rule slowing down large publish forms [#16095](https://github.com/statamic/cms/issues/16095) by @jaygeorge
- Forms 2: Render paragraph and heading fields the same way in Antlers and Blade [#16001](https://github.com/statamic/cms/issues/16001) by @duncanmcclean
- Forms 2: Don't pre-select choice options keyed 0 [#16005](https://github.com/statamic/cms/issues/16005) by @duncanmcclean
- Forms 2: Hide the submission limit when submissions aren't stored [#16006](https://github.com/statamic/cms/issues/16006) by @duncanmcclean
- Keep the current tab when switching forms [#16057](https://github.com/statamic/cms/issues/16057) by @jaygeorge
- Fill old input that wasn't flashed by a form submission [#16028](https://github.com/statamic/cms/issues/16028) by @andjsch
- Forms 2: Validate malformed form builder requests [#16000](https://github.com/statamic/cms/issues/16000) by @duncanmcclean
- Support shorthand hex values in hex_to_rgb modifier [#16063](https://github.com/statamic/cms/issues/16063) by @bardrop
- French translations [#16019](https://github.com/statamic/cms/issues/16019) by @ebeauchamps
- French translations [#16096](https://github.com/statamic/cms/issues/16096) by @ebeauchamps
- Dutch translations [#16058](https://github.com/statamic/cms/issues/16058) by @wiegertschouten



## 6.44.0 (2026-11-24)

### What's new
- Forms 2 [#15039](https://github.com/statamic/cms/issues/15039) by @jasonvarga

### What's fixed
- Conflict with eloquent-driver versions without Forms 2 support [#16021](https://github.com/statamic/cms/issues/16021) by @jasonvarga



## 6.43.2 (2026-11-23)

### What's fixed
- Match the asset table's file name focus outline to entry titles [#16011](https://github.com/statamic/cms/issues/16011) by @jaygeorge
- Improve CP TrimStrings performance with large Bard content [#16012](https://github.com/statamic/cms/issues/16012) by @jasonvarga
- Fix URL parsing for paths containing colons followed by digits [#15997](https://github.com/statamic/cms/issues/15997) by @daun
- Wait for the csrf request before the nocache request [#15994](https://github.com/statamic/cms/issues/15994) by @theluckystrike
- Wipe the static cache store before deleting files on flush [#15991](https://github.com/statamic/cms/issues/15991) by @edalzell
- Stop tree rows with children growing taller than the others [#16014](https://github.com/statamic/cms/issues/16014) by @jaygeorge
- Clear nocache data before the file driver deletes files on flush [#15993](https://github.com/statamic/cms/issues/15993) by @edalzell
- Skip nocache regions missing from the store in the nocache route [#15992](https://github.com/statamic/cms/issues/15992) by @edalzell
- Keep the asset listing cached on remote disks when the watcher is enabled [#15980](https://github.com/statamic/cms/issues/15980) by @edalzell
- Only fill old input into the form that was submitted [#16013](https://github.com/statamic/cms/issues/16013) by @daun



## 6.43.1 (2026-11-21)

### What's fixed
- Fall back to default Glide cache permissions when not configured [#15987](https://github.com/statamic/cms/issues/15987) by @davideprevosto



## 6.43.0 (2026-11-20)

### What's new
- Add a substring parameter to the mark modifier [#15955](https://github.com/statamic/cms/issues/15955) by @edalzell
- Make Glide cache permissions configurable [#15920](https://github.com/statamic/cms/issues/15920) by @duncanmcclean
- Add option to copy data when replacing an asset [#15865](https://github.com/statamic/cms/issues/15865) by @ryanmitchell

### What's fixed
- Rebuild a collection's entries when its sites change [#15906](https://github.com/statamic/cms/issues/15906) by @edalzell
- Fix drag handle shifting when a second Grid row or Replicator set is added [#15913](https://github.com/statamic/cms/issues/15913) by @mynetx
- Fix Vue warning: v-tooltip on ToggleItem in markdown toolbar [#15916](https://github.com/statamic/cms/issues/15916) by @ionutrusenL
- Fix CSRF token mismatch on statically cached pages when using Precognition [#15939](https://github.com/statamic/cms/issues/15939) by @duncanmcclean
- Fix switching sites when creating a term [#15938](https://github.com/statamic/cms/issues/15938) by @duncanmcclean
- Fix reordering a descending collection flipping its order [#15937](https://github.com/statamic/cms/issues/15937) by @duncanmcclean
- Fix contains field conditions against numeric entry IDs [#15936](https://github.com/statamic/cms/issues/15936) by @duncanmcclean
- Fix required validation passing on an emptied Bard field [#15935](https://github.com/statamic/cms/issues/15935) by @duncanmcclean
- Fix site filter not updating after switching sites [#15931](https://github.com/statamic/cms/issues/15931) by @duncanmcclean
- Fix filtering by date range fields [#15924](https://github.com/statamic/cms/issues/15924) by @duncanmcclean
- Fix refresh loop when running Vite dev server [#15923](https://github.com/statamic/cms/issues/15923) by @duncanmcclean
- Prevent editing terms that haven't been created yet [#15922](https://github.com/statamic/cms/issues/15922) by @duncanmcclean
- Fix Glide tag with absolute asset URLs [#15918](https://github.com/statamic/cms/issues/15918) by @duncanmcclean
- Fix half measure static cache serving pages missing from the URL index [#15914](https://github.com/statamic/cms/issues/15914) by @duncanmcclean
- Fix middle ellipsis for unknown font families [#15904](https://github.com/statamic/cms/issues/15904) by @daun
- Fix saving untouched navigation defaults [#15926](https://github.com/statamic/cms/issues/15926) by @duncanmcclean
- Fix fieldtype meta not refreshing after publishing entries and running actions [#15921](https://github.com/statamic/cms/issues/15921) by @duncanmcclean
- Throw an exception when an uploaded file can't be written to the disk [#15919](https://github.com/statamic/cms/issues/15919) by @duncanmcclean
- Keep view shared data dynamic within nocache tags [#15928](https://github.com/statamic/cms/issues/15928) by @duncanmcclean
- Prevent recursive fieldset imports inside nested fields [#15925](https://github.com/statamic/cms/issues/15925) by @duncanmcclean
- Fix translator not discovering strings containing brackets [#15942](https://github.com/statamic/cms/issues/15942) by @duncanmcclean
- Fix select field preview disappearing after reordering replicator sets [#15803](https://github.com/statamic/cms/issues/15803) by @lazerg
- Fix raw markup in tooltips and labels of HTML combobox options [#15915](https://github.com/statamic/cms/issues/15915) by @jasonbaciulis
- Add TypeScript to the Combobox component [#15917](https://github.com/statamic/cms/issues/15917) by @duncanmcclean
- Fix install:eloquent-driver not switching to UuidEntryModel [#15948](https://github.com/statamic/cms/issues/15948) by @jezzdk
- Map the jpeg Glide format to jpg [#15932](https://github.com/statamic/cms/issues/15932) by @lwekuiper
- Don't re-paginate already-paginated URLs in `static:warm` [#15282](https://github.com/statamic/cms/issues/15282) by @steveparks
- Prevent replacing an asset with itself [#15947](https://github.com/statamic/cms/issues/15947) by @edalzell
- Report failed actions as failures [#15950](https://github.com/statamic/cms/issues/15950) by @jacksleight
- Restore links on read-only relationship fields [#15949](https://github.com/statamic/cms/issues/15949) by @jacksleight
- Prevent term localizations from saving a copy of the non-localizable slug [#15952](https://github.com/statamic/cms/issues/15952) by @duncanmcclean
- Fix Antlers profiler tab with Laravel Debugbar 4 [#15957](https://github.com/statamic/cms/issues/15957) by @duncanmcclean
- Keep which indexes are used when the Stache is cleared [#15897](https://github.com/statamic/cms/issues/15897) by @DanielDarrenJones
- Build sibling URIs once when validating a collection tree [#15901](https://github.com/statamic/cms/issues/15901) by @edalzell
- Make each taxonomy into an array once per terms listing [#15876](https://github.com/statamic/cms/issues/15876) by @ryanmitchell
- Use the shared collection sort in multi-collection entries fields [#15953](https://github.com/statamic/cms/issues/15953) by @daun
- Prevent duplicate field handles across imported fieldsets [#15933](https://github.com/statamic/cms/issues/15933) by @duncanmcclean
- Skip a Stache file that is removed while it is being read [#15903](https://github.com/statamic/cms/issues/15903) by @joshdaugherty
- Don't store nocache regions for uncached responses [#15945](https://github.com/statamic/cms/issues/15945) by @edalzell
- Fix `raw` modifier on values returned from tags [#15874](https://github.com/statamic/cms/issues/15874) by @duncanmcclean
- Only process visible columns on the first users listing request [#15969](https://github.com/statamic/cms/issues/15969) by @edalzell
- Keep the uploaded extension when the source preset doesn't convert the file [#15972](https://github.com/statamic/cms/issues/15972) by @brstreet2
- Cache term augmentation with taxonomy-qualified ID [#15974](https://github.com/statamic/cms/issues/15974) by @Boefjim
- Stop every save queuing a full reindex while the Comb index is missing [#15981](https://github.com/statamic/cms/issues/15981) by @edalzell
- Don't regenerate asset meta when a value is null [#15978](https://github.com/statamic/cms/issues/15978) by @edalzell
- Fix the Control Panel crashing when an addon is configured with an edition it doesn't have [#15973](https://github.com/statamic/cms/issues/15973) by @duncanmcclean
- Fix non-interactive make:user with Eloquent users [#15943](https://github.com/statamic/cms/issues/15943) by @edalzell
- Only send the counts of replicator sets and grid rows to listings [#15811](https://github.com/statamic/cms/issues/15811) by @DanielDarrenJones
- French translations [#15910](https://github.com/statamic/cms/issues/15910) by @ebeauchamps
- Add missing French translations for save shortcut tooltips [#15941](https://github.com/statamic/cms/issues/15941) by @lazerg
- Fix Latin letters in Russian and Ukrainian currency names [#15982](https://github.com/statamic/cms/issues/15982) by @bardrop
- Bump follow-redirects from 1.16.1 to 1.16.3 in the npm_and_yarn group across 1 directory [#15911](https://github.com/statamic/cms/issues/15911) by @dependabot



## 6.42.0 (2026-11-13)

### What's new
- Add Full mode to the Assets fieldtype [#15873](https://github.com/statamic/cms/issues/15873) by @jackmcdade

### What's fixed
- Warm paginated pages without holding up the rest of static:warm [#15852](https://github.com/statamic/cms/issues/15852) by @DanielDarrenJones
- Don't make the directory before every write to a Flysystem disk [#15855](https://github.com/statamic/cms/issues/15855) by @DanielDarrenJones
- Flush the dedicated static_cache store on invalidation [#15861](https://github.com/statamic/cms/issues/15861) by @edalzell
- Fix `collection:next` and `collection:previous` tags with dated collection entries [#15864](https://github.com/statamic/cms/issues/15864) by @duncanmcclean
- Reset memoized Stache state when an Octane request arrives [#15858](https://github.com/statamic/cms/issues/15858) by @DanielDarrenJones
- Only apply taxonomy wheres to an entry query once [#15867](https://github.com/statamic/cms/issues/15867) by @ryanmitchell
- Fix chained whereTaxonomyNotIn only excluding entries in all of them [#15868](https://github.com/statamic/cms/issues/15868) by @ryanmitchell
- Only select one row in Eloquent query builder first() [#15869](https://github.com/statamic/cms/issues/15869) by @ryanmitchell
- Don't filter Terms fieldtype values by collection usage [#15870](https://github.com/statamic/cms/issues/15870) by @ryanmitchell
- Make each term once when building term indexes [#15871](https://github.com/statamic/cms/issues/15871) by @ryanmitchell
- Build term associations once when warming the Stache [#15872](https://github.com/statamic/cms/issues/15872) by @ryanmitchell
- Fix files outside the root being treated as within it [#15886](https://github.com/statamic/cms/issues/15886) by @jasonvarga
- Skip Antlers for site values that are only config [#15887](https://github.com/statamic/cms/issues/15887) by @DanielDarrenJones
- Work search results out once when paginating [#15889](https://github.com/statamic/cms/issues/15889) by @DanielDarrenJones
- Look an entries field's entries up once in listings [#15890](https://github.com/statamic/cms/issues/15890) by @DanielDarrenJones
- Work out what an assets field preloads about its container once [#15893](https://github.com/statamic/cms/issues/15893) by @DanielDarrenJones
- Bring back month/year navigation in the date picker [#15892](https://github.com/statamic/cms/issues/15892) by @duncanmcclean
- Lowercase what an equals where is looking for once [#15894](https://github.com/statamic/cms/issues/15894) by @DanielDarrenJones
- Work the pattern for a like where out once [#15895](https://github.com/statamic/cms/issues/15895) by @DanielDarrenJones
- Prepare Stache sort values once instead of on every comparison [#15877](https://github.com/statamic/cms/issues/15877) by @DanielDarrenJones
- Write each index once when a structured collection is reordered [#15888](https://github.com/statamic/cms/issues/15888) by @DanielDarrenJones
- Leave term associations alone when a saved entry's terms haven't changed [#15882](https://github.com/statamic/cms/issues/15882) by @DanielDarrenJones
- Only look through the taxonomies a term query's ids name [#15878](https://github.com/statamic/cms/issues/15878) by @DanielDarrenJones
- Fix duplicate ids being lost when the Stache is cleared and warmed in one process [#15883](https://github.com/statamic/cms/issues/15883) by @DanielDarrenJones
- Skip empty-list lookups in the Entries fieldtype and Stache whereIn [#15879](https://github.com/statamic/cms/issues/15879) by @DanielDarrenJones
- German translations [#15875](https://github.com/statamic/cms/issues/15875) by @helloDanuk



## 6.41.0 (2026-11-11)

### What's new
- Add compact mode to the Assets fieldtype [#15819](https://github.com/statamic/cms/issues/15819) by @jackmcdade
- Allow the static warm job class to be configured [#15800](https://github.com/statamic/cms/issues/15800) by @ryanmitchell
- Add `Statamic::hasBooted()` [#15823](https://github.com/statamic/cms/issues/15823) by @edalzell
- Add `cp.after_save` config option [#15824](https://github.com/statamic/cms/issues/15824) by @el-schneider
- Add page and image explorers to Cache Manager [#15844](https://github.com/statamic/cms/issues/15844) by @jackmcdade

### What's fixed
- Fix Stache watcher missing file changes made right after a refresh [#15781](https://github.com/statamic/cms/issues/15781) by @lazerg
- Fix Vue warning: v-tooltip on Switch in replicator and bard sets [#15786](https://github.com/statamic/cms/issues/15786) by @ionutrusenL
- Fix onUnmounted warning in toggleArchitecturalBackground [#15791](https://github.com/statamic/cms/issues/15791) by @ionutrusenL
- Fix Vue warning: v-tooltip on Badge overrides its children [#15792](https://github.com/statamic/cms/issues/15792) by @ionutrusenL
- Fix Vue warning: v-text on Button overrides its children [#15790](https://github.com/statamic/cms/issues/15790) by @ionutrusenL
- Let `bool_string` output `false` for null values [#15782](https://github.com/statamic/cms/issues/15782) by @shadetheory
- Batch URL invalidation in the application static cacher [#15778](https://github.com/statamic/cms/issues/15778) by @ryanmitchell
- Fix nocache pagination when ignoring query strings [#15788](https://github.com/statamic/cms/issues/15788) by @lazerg
- Fix last login errors when the app uses CarbonImmutable [#15793](https://github.com/statamic/cms/issues/15793) by @jhhazelaar
- Reset Antlers interpolated variables between requests [#15815](https://github.com/statamic/cms/issues/15815) by @lazerg
- Hide seconds in date picker timezone hover card unless enabled [#15804](https://github.com/statamic/cms/issues/15804) by @joshuablum
- Fix please not finding app commands on Laravel 13.36+ [#15809](https://github.com/statamic/cms/issues/15809) by @lazerg
- Include unpublished entries in the command palette search [#15810](https://github.com/statamic/cms/issues/15810) by @lazerg
- Speed up Stache file traversal [#15821](https://github.com/statamic/cms/issues/15821) by @ryanmitchell
- Keep listing columns when the response doesn't include any [#15801](https://github.com/statamic/cms/issues/15801) by @duncanmcclean
- Work out fieldtype config defaults once per request [#15805](https://github.com/statamic/cms/issues/15805) by @DanielDarrenJones
- Fix entry URIs going stale when a tree file changes on disk [#15798](https://github.com/statamic/cms/issues/15798) by @DanielDarrenJones
- Stop Safari flashing when scrolling the Control Panel quickly [#15831](https://github.com/statamic/cms/issues/15831) by @jaygeorge
- Stop Safari clipping the corners of publish section cards [#15834](https://github.com/statamic/cms/issues/15834) by @jaygeorge
- Speed up cold Stache entry builds [#15826](https://github.com/statamic/cms/issues/15826) by @ryanmitchell
- Treat Outpost timeouts as failed requests [#15827](https://github.com/statamic/cms/issues/15827) by @duncanmcclean
- Faster YAML parsing [#15838](https://github.com/statamic/cms/issues/15838) by @ryanmitchell
- Look up each tree page's entry once when building the CP tree [#15812](https://github.com/statamic/cms/issues/15812) by @DanielDarrenJones
- Build URLs for placeholder routes without creating an Antlers parser [#15841](https://github.com/statamic/cms/issues/15841) by @DanielDarrenJones
- Speed up Stache entry file filtering on multisite [#15825](https://github.com/statamic/cms/issues/15825) by @ryanmitchell
- Look term associations up instead of reading through all of them [#15846](https://github.com/statamic/cms/issues/15846) by @DanielDarrenJones
- Don't keep two copies of every entry in memory while building the Stache [#15795](https://github.com/statamic/cms/issues/15795) by @DanielDarrenJones
- Keep parsed blueprint and fieldset YAML between requests [#15813](https://github.com/statamic/cms/issues/15813) by @DanielDarrenJones
- Reuse the nav tag's tree when a nav is output more than once [#15845](https://github.com/statamic/cms/issues/15845) by @DanielDarrenJones
- Arabic translations [#15785](https://github.com/statamic/cms/issues/15785) by @rezbouchabou
- Dutch translations [#15794](https://github.com/statamic/cms/issues/15794) by @wiegertschouten
- German translations [#15848](https://github.com/statamic/cms/issues/15848) by @helloDanuk



## 6.40.0 (2026-11-03)

### What's new
- Add Heading buttons to the Markdown fieldtype [#15753](https://github.com/statamic/cms/issues/15753) by @jackmcdade
- Add limit and offset parameters to the nav tag [#15777](https://github.com/statamic/cms/issues/15777) by @mynetx

### What's fixed
- Keep only one uploaded asset in a link field [#15756](https://github.com/statamic/cms/issues/15756) by @mynetx
- Fix infinite recursion on self-referencing redirects [#15746](https://github.com/statamic/cms/issues/15746) by @marcorieser
- Show select option labels for numeric keys in form submissions [#15744](https://github.com/statamic/cms/issues/15744) by @mynetx
- Use absolute URL in link index column for entries on another site [#15755](https://github.com/statamic/cms/issues/15755) by @edalzell
- Fix GraphQL and REST API response caches missing keys on invalidation under concurrent requests [#15747](https://github.com/statamic/cms/issues/15747) by @duncanmcclean
- Only add the required attribute to checkboxes with a single option [#15760](https://github.com/statamic/cms/issues/15760) by @mynetx
- Fix invalid ARIA in the command palette [#15759](https://github.com/statamic/cms/issues/15759) by @mynetx
- Fix nocache directory permissions [#15762](https://github.com/statamic/cms/issues/15762) by @duncanmcclean
- Fix update badge showing "0" when using Redis as cache store [#15767](https://github.com/statamic/cms/issues/15767) by @joshuablum
- Speed up rendering icons by only importing each one once [#15766](https://github.com/statamic/cms/issues/15766) by @duncanmcclean
- Remove unused fieldtype meta [#15769](https://github.com/statamic/cms/issues/15769) by @duncanmcclean
- Speed up permission checks [#15773](https://github.com/statamic/cms/issues/15773) by @duncanmcclean
- Disable Inertia DevTools in the Control Panel [#15774](https://github.com/statamic/cms/issues/15774) by @duncanmcclean
- Speed up button groups on large entries [#15765](https://github.com/statamic/cms/issues/15765) by @duncanmcclean
- Only build common field option defaults once [#15772](https://github.com/statamic/cms/issues/15772) by @duncanmcclean
- Show a loading indicator while Bard loads [#15770](https://github.com/statamic/cms/issues/15770) by @duncanmcclean
- Only render Bard toolbar buttons when they're needed [#15768](https://github.com/statamic/cms/issues/15768) by @duncanmcclean
- Fix toggling Markdown formatting on multi-line selections [#15775](https://github.com/statamic/cms/issues/15775) by @mynetx
- Fix new entries in structured collections having no URL until the next request [#15776](https://github.com/statamic/cms/issues/15776) by @mynetx
- Avoid parsing every file when clearing a cold Stache [#15771](https://github.com/statamic/cms/issues/15771) by @duncanmcclean
- French translations [#15757](https://github.com/statamic/cms/issues/15757) by @ebeauchamps



## 6.39.0 (2026-10-29)

### What's new
- Add fieldtype inspection commands [#15737](https://github.com/statamic/cms/issues/15737) by @jackmcdade

### What's fixed
- Fix HTML getting encoded when pasting a copied Bard set [#15718](https://github.com/statamic/cms/issues/15718) by @mynetx
- Send Statamic user agent in Outpost/API requests [#15727](https://github.com/statamic/cms/issues/15727) by @duncanmcclean
- Fix site handle warning not showing when saving sites [#15722](https://github.com/statamic/cms/issues/15722) by @lazerg
- Fix relationship select field crashing when switching localizations [#15485](https://github.com/statamic/cms/issues/15485) by @duncanmcclean
- Fix nested Bard losing characters when typing fast [#15717](https://github.com/statamic/cms/issues/15717) by @o1y
- Fix Comb boolean words being used as raw regex [#15723](https://github.com/statamic/cms/issues/15723) by @edalzell
- Fix Search utility when index names are customized [#15729](https://github.com/statamic/cms/issues/15729) by @jasonbaciulis
- Lock the Comb index file across each read-modify-write [#15725](https://github.com/statamic/cms/issues/15725) by @edalzell
- Fix "Discard and use existing file" adding an asset that doesn't exist [#15716](https://github.com/statamic/cms/issues/15716) by @mynetx
- Look up the Comb index once when paginating search results [#15724](https://github.com/statamic/cms/issues/15724) by @edalzell
- Prevent `static:warm` from dropping `--header` values on paginated pages [#15278](https://github.com/statamic/cms/issues/15278) by @steveparks
- Write the Comb index once when updating on a sync queue [#15726](https://github.com/statamic/cms/issues/15726) by @edalzell
- Harden user augmentation [#15733](https://github.com/statamic/cms/issues/15733) by @tsurutanmen
- Fix infinite recursion when evaluating cyclic link fields [#15731](https://github.com/statamic/cms/issues/15731) by @qmeister
- Fix duplicate localizations [#15732](https://github.com/statamic/cms/issues/15732) by @qmeister
- Keep the compact array popover within small screens [#15738](https://github.com/statamic/cms/issues/15738) by @mynetx
- Stop parallel Stache warming losing cached index usages [#15736](https://github.com/statamic/cms/issues/15736) by @edalzell
- Defer image cache stats in the Cache Manager [#15743](https://github.com/statamic/cms/issues/15743) by @duncanmcclean
- Fix duplicate labels on Bard, Replicator & Group fields in Grid tables [#15750](https://github.com/statamic/cms/issues/15750) by @duncanmcclean
- Keep crop copies in the asset selector [#15741](https://github.com/statamic/cms/issues/15741) by @duncanmcclean
- Bump `prosemirror-view` to 1.42.8 [#15752](https://github.com/statamic/cms/issues/15752) by @duncanmcclean
- Fix CP header avatar for assets in private containers [#15611](https://github.com/statamic/cms/issues/15611) by @lazerg
- Add missing English translation for elevated session verification code [#15742](https://github.com/statamic/cms/issues/15742) by @duncanmcclean
- Bump the npm_and_yarn group across 1 directory with 2 updates [#15751](https://github.com/statamic/cms/issues/15751) by @dependabot



## 6.38.0 (2026-10-23)

### What's new
- Drag assets and folders onto breadcrumbs [#15677](https://github.com/statamic/cms/issues/15677) by @jaygeorge
- Drag a whole selection of assets at once [#15678](https://github.com/statamic/cms/issues/15678) by @jaygeorge
- Add Cloudflare Stream support to the video fieldtype [#15459](https://github.com/statamic/cms/issues/15459) by @edalzell
- Allow Live Preview while creating entries [#15648](https://github.com/statamic/cms/issues/15648) by @matsantosz

### What's fixed
- Fix dragging assets onto folders in list view [#15676](https://github.com/statamic/cms/issues/15676) by @jaygeorge
- Don't rebuild Bard editors when the content hasn't changed [#15700](https://github.com/statamic/cms/issues/15700) by @o1y
- Fix Bard sets picking up wrong values when splitting a list [#15701](https://github.com/statamic/cms/issues/15701) by @o1y
- Fix Bard set fields losing characters when typing fast [#15702](https://github.com/statamic/cms/issues/15702) by @o1y
- Keep Bard set node views alive across saves [#15689](https://github.com/statamic/cms/issues/15689) by @edalzell
- Fix spacing between wrapped combobox chips [#15708](https://github.com/statamic/cms/issues/15708) by @jaygeorge
- Optically centre badge text [#15710](https://github.com/statamic/cms/issues/15710) by @jaygeorge
- Optically centre chip text [#15711](https://github.com/statamic/cms/issues/15711) by @jaygeorge
- Fix Bard set dropdowns closing right after opening [#15709](https://github.com/statamic/cms/issues/15709) by @o1y
- Persist Replicator set collapse state to meta [#15688](https://github.com/statamic/cms/issues/15688) by @edalzell
- Stop deep-watching publish container meta [#15713](https://github.com/statamic/cms/issues/15713) by @o1y
- German translations [#15707](https://github.com/statamic/cms/issues/15707) by @helloDanuk
- French translations [#15706](https://github.com/statamic/cms/issues/15706) by @ebeauchamps



## 6.37.0 (2026-10-22)

### What's new
- Add --no-cache-clear option to statamic:install [#15664](https://github.com/statamic/cms/issues/15664) by @edalzell
- Expose expanded sections on tabs [#15694](https://github.com/statamic/cms/issues/15694) by @jasonvarga

### What's fixed
- Make read-only fields easier to spot [#15663](https://github.com/statamic/cms/issues/15663) by @jaygeorge
- Fix cache misses for namespaced and subfolder fieldsets [#15666](https://github.com/statamic/cms/issues/15666) by @daun
- Skip driver check for universally supported image formats [#15665](https://github.com/statamic/cms/issues/15665) by @daun
- Only check the selected site when building the navigation sidebar items [#15668](https://github.com/statamic/cms/issues/15668) by @lazerg
- Remove architectural lines when leaving a navigation page [#15681](https://github.com/statamic/cms/issues/15681) by @jaygeorge
- Speed up Stache entry queries by id and by value [#15669](https://github.com/statamic/cms/issues/15669) by @porstendorfer
- Refetch bulk actions when selections are replaced [#15674](https://github.com/statamic/cms/issues/15674) by @jaygeorge
- Resolve validation placeholders for fields inside a Group [#15670](https://github.com/statamic/cms/issues/15670) by @mynetx
- Keep elastic textareas sized to their content [#15683](https://github.com/statamic/cms/issues/15683) by @o1y
- Speed up the control panel on large entries [#15679](https://github.com/statamic/cms/issues/15679) by @o1y
- Make field ids unique across publish containers [#15682](https://github.com/statamic/cms/issues/15682) by @mynetx
- Fix assignments leaking from Antlers includes rendered inside loops [#15671](https://github.com/statamic/cms/issues/15671) by @daun
- Keep keyboard focus inside the licensing alert [#15673](https://github.com/statamic/cms/issues/15673) by @jaygeorge
- Make Stack and Modal close buttons respect beforeClose [#15685](https://github.com/statamic/cms/issues/15685) by @jasonvarga
- Handle invalid outpost responses [#15691](https://github.com/statamic/cms/issues/15691) by @jasonvarga
- Harden glide query param logic [#15693](https://github.com/statamic/cms/issues/15693) by @jasonvarga
- Fix dragging assets onto folders in the asset selector [#15695](https://github.com/statamic/cms/issues/15695) by @jasonvarga
- Fix CP downloads for Inertia requests on inertia-laravel 3.5.2 [#15697](https://github.com/statamic/cms/issues/15697) by @jasonvarga
- Bump the github-actions group with 3 updates [#15672](https://github.com/statamic/cms/issues/15672) by @dependabot
- Bump follow-redirects from 1.16.0 to 1.16.1 [#15686](https://github.com/statamic/cms/issues/15686) by @dependabot
- Bump the npm_and_yarn group across 1 directory with 2 updates [#15696](https://github.com/statamic/cms/issues/15696) by @dependabot



## 6.36.0 (2026-10-16)

### What's new
- Allow ensuring fields in fieldsets [#11097](https://github.com/statamic/cms/issues/11097) by @duncanmcclean
- Append configs before and after [#15067](https://github.com/statamic/cms/issues/15067) by @jackmcdade
- Autocomplete editor [#15055](https://github.com/statamic/cms/issues/15055) by @jasonvarga

### What's fixed
- Fall back to full page load when Firefox hits history size limit [#15601](https://github.com/statamic/cms/issues/15601) by @duncanmcclean
- Refresh the asset listing after a container action completes [#15600](https://github.com/statamic/cms/issues/15600) by @jacksleight
- Fix Bard Character Limit [#15597](https://github.com/statamic/cms/issues/15597) by @jackmcdade
- Add a timeout to Marketplace API requests [#15591](https://github.com/statamic/cms/issues/15591) by @lazerg
- Fix quadratic required-word matching in Comb search [#15578](https://github.com/statamic/cms/issues/15578) by @edalzell
- Improve performance of non-Inertia control panel responses [#15477](https://github.com/statamic/cms/issues/15477) by @lazerg
- Modal remove behind from accessibility tree [#15569](https://github.com/statamic/cms/issues/15569) by @jaygeorge
- Fix lost URL tracking in the static cache under concurrent requests [#15606](https://github.com/statamic/cms/issues/15606) by @edalzell
- Hide section behavior control where imported sections can't be preserved [#15604](https://github.com/statamic/cms/issues/15604) by @jaygeorge
- Open command palette items in a new tab with Cmd+Enter [#15614](https://github.com/statamic/cms/issues/15614) by @jaygeorge
- Show asset editor saving state on the Save button [#15617](https://github.com/statamic/cms/issues/15617) by @jaygeorge
- Save the asset editor with Cmd+S [#15618](https://github.com/statamic/cms/issues/15618) by @jaygeorge
- Fix `is_homepage` when trailing slashes are enforced [#15613](https://github.com/statamic/cms/issues/15613) by @jhhazelaar
- Improve list of CP's formatting locales [#15589](https://github.com/statamic/cms/issues/15589) by @joshuablum
- Keep the architectural background lines thin on wide screens [#15625](https://github.com/statamic/cms/issues/15625) by @jaygeorge
- Fix the CP's missing italic font [#15630](https://github.com/statamic/cms/issues/15630) by @jaygeorge
- Fix table row hover sticking in Safari [#15638](https://github.com/statamic/cms/issues/15638) by @jaygeorge
- Stache index cleanup [#15641](https://github.com/statamic/cms/issues/15641) by @jasonvarga
- Give Switch controls an accessible name [#15575](https://github.com/statamic/cms/issues/15575) by @jaygeorge
- Fix duplicate burger ARIA id and empty-state heading order [#15572](https://github.com/statamic/cms/issues/15572) by @jaygeorge
- Use keyboard to reorder replicator sets [#15592](https://github.com/statamic/cms/issues/15592) by @jaygeorge
- Don't autofocus Licensing Alert actions [#15571](https://github.com/statamic/cms/issues/15571) by @jaygeorge
- Start image crops at the full image [#15631](https://github.com/statamic/cms/issues/15631) by @jaygeorge
- Make the save and close keyboard shortcut consistent [#15619](https://github.com/statamic/cms/issues/15619) by @jaygeorge
- Consistent read only states [#14667](https://github.com/statamic/cms/issues/14667) by @jaygeorge
- Associate ui/Field labels with nested controls [#15573](https://github.com/statamic/cms/issues/15573) by @jaygeorge
- Fix/15396 field error association [#15576](https://github.com/statamic/cms/issues/15576) by @jaygeorge
- Fix/15401 nested interactive controls [#15580](https://github.com/statamic/cms/issues/15580) by @jaygeorge
- Bard set selection/focus outline improvements [#14336](https://github.com/statamic/cms/issues/14336) by @jaygeorge
- Select all entries, including all pages [#15283](https://github.com/statamic/cms/issues/15283) by @jaygeorge
- Give the Replicator's add set button an accessible name [#15644](https://github.com/statamic/cms/issues/15644) by @jaygeorge
- Escape bound attributes passed to components from Antlers [#15624](https://github.com/statamic/cms/issues/15624) by @jacksleight
- Stagger Outpost pings [#15649](https://github.com/statamic/cms/issues/15649) by @duncanmcclean
- Cache Entry::descendants() per request [#15645](https://github.com/statamic/cms/issues/15645) by @joshuablum
- Fix crash when the license key file lists uninstalled addons [#15651](https://github.com/statamic/cms/issues/15651) by @joshuablum
- Handle empty Marketplace client responses [#15654](https://github.com/statamic/cms/issues/15654) by @joshuablum
- Rebuild the nav preferences tree after resetting customizations [#15656](https://github.com/statamic/cms/issues/15656) by @wakqasahmed
- Don't fetch Marketplace data during offline license validation [#15653](https://github.com/statamic/cms/issues/15653) by @joshuablum
- Fix taxonomy index terms for multi-site and Blade [#15646](https://github.com/statamic/cms/issues/15646) by @joshuablum
- Fix blueprint fields being rebuilt for every entry [#15639](https://github.com/statamic/cms/issues/15639) by @daun
- Keep true and false strings in component attributes from Antlers [#15626](https://github.com/statamic/cms/issues/15626) by @jacksleight
- Use proportional figures by default [#15660](https://github.com/statamic/cms/issues/15660) by @jaygeorge
- Fix `default: current` Users fieldtype behavior [#15072](https://github.com/statamic/cms/issues/15072) by @joshuablum
- Show a loading state while the icon and template fieldtypes fetch their options [#15633](https://github.com/statamic/cms/issues/15633) by @duncanmcclean
- Fix the actions dropdown separator and refresh listings after item actions [#15629](https://github.com/statamic/cms/issues/15629) by @duncanmcclean
- Hide Assets fieldtype's "Restrict to Folder" toggle when using a dynamic folder [#15635](https://github.com/statamic/cms/issues/15635) by @joshuablum
- Improve the UX of taggable comboboxes [#15249](https://github.com/statamic/cms/issues/15249) by @duncanmcclean
- Even out fieldtype icon stroke widths [#15661](https://github.com/statamic/cms/issues/15661) by @jaygeorge



## 6.35.1 (2026-10-06)

### What's fixed
- Harden asset authorization [#15196](https://github.com/statamic/cms/issues/15196) by @duncanmcclean
- Fix Forgot Password balance [#15581](https://github.com/statamic/cms/issues/15581) by @jaygeorge
- Tighten SVG sanitization [#15582](https://github.com/statamic/cms/issues/15582) by @jasonvarga
- Harden remote URL validation [#15584](https://github.com/statamic/cms/issues/15584) by @jasonvarga
- Fix theme resetting after leaving preferences page [#15579](https://github.com/statamic/cms/issues/15579) by @duncanmcclean
- Fix fieldtypes extending Replicator when adding sets [#15574](https://github.com/statamic/cms/issues/15574) by @joshuablum
- Tighten class based validation rules [#15585](https://github.com/statamic/cms/issues/15585) by @jasonvarga
- Compare field conditions without eval() [#15564](https://github.com/statamic/cms/issues/15564) by @bpmore
- Fix scheduled and expired status queries when both date behaviors are private [#15577](https://github.com/statamic/cms/issues/15577) by @wakqasahmed
- Respect collection wheres inside nested where closures [#15563](https://github.com/statamic/cms/issues/15563) by @lazerg
- Harden user file paths [#15593](https://github.com/statamic/cms/issues/15593) by @jasonvarga
- French translations [#15565](https://github.com/statamic/cms/issues/15565) by @ebeauchamps
- Danish translations [#15570](https://github.com/statamic/cms/issues/15570) by @FoksVHox
- Bump the npm_and_yarn group across 1 directory with 3 updates [#15568](https://github.com/statamic/cms/issues/15568) by @dependabot
- Bump the npm_and_yarn group across 1 directory with 3 updates [#15587](https://github.com/statamic/cms/issues/15587) by @dependabot



## 6.35.0 (2026-10-01)

### What's new
- Add placeholder support to code fieldtype [#15519](https://github.com/statamic/cms/issues/15519) by @daun
- Implement includes_any field condition [#13135](https://github.com/statamic/cms/issues/13135) by @miicah
- Make actions available in a collection tree view [#14331](https://github.com/statamic/cms/issues/14331) by @Devsome
- Augment video fields to a value object carrying the provider [#15458](https://github.com/statamic/cms/issues/15458) by @edalzell
- Add id and privacy hash to augmented video values [#15553](https://github.com/statamic/cms/issues/15553) by @jasonvarga

### What's fixed
- Make Outpost resolve lazily [#15520](https://github.com/statamic/cms/issues/15520) by @daun
- Memoize version read [#15521](https://github.com/statamic/cms/issues/15521) by @daun
- Invalidate static cache when an asset is reuploaded [#15514](https://github.com/statamic/cms/issues/15514) by @lazerg
- Avoid marking entries dirty when the assets fieldtype reloads [#15518](https://github.com/statamic/cms/issues/15518) by @lazerg
- Delete revisions when an entry is deleted [#15499](https://github.com/statamic/cms/issues/15499) by @ecomunicare
- Fix Bard read-only background [#15053](https://github.com/statamic/cms/issues/15053) by @daun
- Use the fieldtype's config() when building the publish array [#15148](https://github.com/statamic/cms/issues/15148) by @duncanmcclean
- Pass validation replacements when storing and updating terms [#15352](https://github.com/statamic/cms/issues/15352) by @duncanmcclean
- Prevent logging GitHub bypassed rule violations as git errors [#15525](https://github.com/statamic/cms/issues/15525) by @lazerg
- Fix `computed property "saving" is readonly` warnings on publish forms [#14871](https://github.com/statamic/cms/issues/14871) by @duncanmcclean
- Improve performance of data reference updates [#15089](https://github.com/statamic/cms/issues/15089) by @daun
- Short-circuit a Value wrapping null before it reaches a modifier [#15540](https://github.com/statamic/cms/issues/15540) by @joshdaugherty
- Only recreate the fake Stache directory when it's gone [#15538](https://github.com/statamic/cms/issues/15538) by @joshdaugherty
- Fail `contains` field conditions against an object instead of throwing [#15535](https://github.com/statamic/cms/issues/15535) by @joshdaugherty
- Invert custom field conditions only once under `unless` and `hide_when` [#15533](https://github.com/statamic/cms/issues/15533) by @joshdaugherty
- Match `contains_any` values literally in field conditions [#15531](https://github.com/statamic/cms/issues/15531) by @joshdaugherty
- Fix booleans being considered empty by field conditions [#15529](https://github.com/statamic/cms/issues/15529) by @joshdaugherty
- Give unsaved entries their own blueprint cache key [#15509](https://github.com/statamic/cms/issues/15509) by @lwekuiper
- Augment appended form config fields in emails [#15510](https://github.com/statamic/cms/issues/15510) by @lwekuiper
- Measure ArrayableString values as strings in the length modifier [#15543](https://github.com/statamic/cms/issues/15543) by @jasonvarga
- Show actions on the root page in collection tree view [#15547](https://github.com/statamic/cms/issues/15547) by @duncanmcclean
- Harden impersonation action [#15545](https://github.com/statamic/cms/issues/15545) by @duncanmcclean
- Only count published entries in augmented entries fields [#15546](https://github.com/statamic/cms/issues/15546) by @duncanmcclean
- Apply search index query scope alongside filter when saving items [#15544](https://github.com/statamic/cms/issues/15544) by @duncanmcclean
- Give each Stache traversal its own filter [#15551](https://github.com/statamic/cms/issues/15551) by @joshdaugherty
- Forget the structure's memoized collection on collection save and delete [#15549](https://github.com/statamic/cms/issues/15549) by @joshdaugherty
- Make the video Embed method based and add trackable embed urls [#15554](https://github.com/statamic/cms/issues/15554) by @jasonvarga
- Don't translate validation rule labels [#15558](https://github.com/statamic/cms/issues/15558) by @helloDanuk
- Add info fieldtype title to translator [#15555](https://github.com/statamic/cms/issues/15555) by @helloDanuk
- German translations [#15559](https://github.com/statamic/cms/issues/15559) by @helloDanuk



## 6.34.1 (2026-09-23)

### What's fixed
- Ensure the nocache view directory exists [#15505](https://github.com/statamic/cms/issues/15505) by @lazerg



## 6.34.0 (2026-09-22)

### What's new
- Allow choosing which columns to export form submissions [#15347](https://github.com/statamic/cms/issues/15347) by @duncanmcclean
- Improve Storybook agent readiness [#15448](https://github.com/statamic/cms/issues/15448) by @joshuablum
- Asset container actions [#15461](https://github.com/statamic/cms/issues/15461) by @jacksleight
- Allow static cache JS to be externalized [#15342](https://github.com/statamic/cms/issues/15342) by @ryanmitchell
- Hybrid Glide image caching [#14570](https://github.com/statamic/cms/issues/14570) by @duncanmcclean

### What's fixed
- Fix deleted terms reappearing after clearing the Stache [#15426](https://github.com/statamic/cms/issues/15426) by @duncanmcclean
- Fix registered icon sets being lost in queue workers [#15468](https://github.com/statamic/cms/issues/15468) by @lazerg
- Fix assets listing erroring when `max_files` is changed from 1 to multiple [#15472](https://github.com/statamic/cms/issues/15472) by @duncanmcclean
- Re-render publish tabs and sections when the blueprint changes [#15474](https://github.com/statamic/cms/issues/15474) by @duncanmcclean
- Rate limit and tighten the password protection form [#15466](https://github.com/statamic/cms/issues/15466) by @bpmore
- Move nocache views to Statamic temporary storage [#15363](https://github.com/statamic/cms/issues/15363) by @jackmcdade
- Fix TypeError when a request sends a non-string token [#15478](https://github.com/statamic/cms/issues/15478) by @lazerg
- Fix case-insensitive whereIn queries [#15464](https://github.com/statamic/cms/issues/15464) by @jackmcdade
- Invalidate old static cache entries on entry URL changes [#15021](https://github.com/statamic/cms/issues/15021) by @mynetx
- Fix `$vite` type annotation on `AddonServiceProvider` [#15480](https://github.com/statamic/cms/issues/15480) by @daun
- Register passkeys as discoverable credentials [#15491](https://github.com/statamic/cms/issues/15491) by @duncanmcclean
- Fix addon settings not being found when the addon has a custom slug [#15495](https://github.com/statamic/cms/issues/15495) by @duncanmcclean
- Fix static cache invalidation rules for multisite with relative site URLs [#15493](https://github.com/statamic/cms/issues/15493) by @joshuablum
- Fix infinite recursion when a non-public data method matches an augmented key [#15482](https://github.com/statamic/cms/issues/15482) by @daun
- Fix enforced two factor setup elevation [#15329](https://github.com/statamic/cms/issues/15329) by @duncanmcclean
- Fix field alignment when field actions are visible [#15487](https://github.com/statamic/cms/issues/15487) by @lazerg
- Avoid folder icon shrinking in narrow rows [#15502](https://github.com/statamic/cms/issues/15502) by @daun
- Fix Livewire CSRF script error when `livewireScriptConfig` is undefined [#15483](https://github.com/statamic/cms/issues/15483) by @joshuablum
- Fix editing date fields displayed in a timezone other than the browser's [#15500](https://github.com/statamic/cms/issues/15500) by @duncanmcclean
- French translations [#15488](https://github.com/statamic/cms/issues/15488) by @ebeauchamps
- Turkish translations [#15492](https://github.com/statamic/cms/issues/15492) by @sineld
- Turkish translations [#15496](https://github.com/statamic/cms/issues/15496) by @sineld
- Japanese translations [#15471](https://github.com/statamic/cms/issues/15471) by @shimo0612
- Bump smol-toml from 1.6.1 to 1.8.0 [#15479](https://github.com/statamic/cms/issues/15479) by @jasonvarga



## 6.33.0 (2026-09-16)

### What's new
- Add Info fieldtype [#15368](https://github.com/statamic/cms/issues/15368) by @joshuablum
- Add `--connection` and `--queue` options to `search:update` [#15357](https://github.com/statamic/cms/issues/15357) by @edalzell

### What's fixed
- Give reference updater fields the item being updated as their parent [#15443](https://github.com/statamic/cms/issues/15443) by @jasonvarga
- Allow fieldtypes to have an "icon" config field [#15444](https://github.com/statamic/cms/issues/15444) by @jasonvarga
- Relax group/grid fieldtype check in `ReplicatorController` [#14068](https://github.com/statamic/cms/issues/14068) by @duncanmcclean
- Fix default values and fieldtype meta after saving entries and terms [#15427](https://github.com/statamic/cms/issues/15427) by @duncanmcclean
- Use the nav item's current tree depth in the page editor [#15425](https://github.com/statamic/cms/issues/15425) by @duncanmcclean
- Add autocomplete defaults to the user blueprint's name and email fields [#15423](https://github.com/statamic/cms/issues/15423) by @duncanmcclean
- Don't reset revisions when saving a collection with the field hidden [#15431](https://github.com/statamic/cms/issues/15431) by @lazerg
- Invalidate moved entries' new URLs when a collection tree is saved [#15361](https://github.com/statamic/cms/issues/15361) by @duncanmcclean
- Fix listing search label and empty table header cells [#15406](https://github.com/statamic/cms/issues/15406) by @bpmore
- Fix Bard sets showing the wrong values after saving [#15445](https://github.com/statamic/cms/issues/15445) by @duncanmcclean
- Fix Comb returning 500 when matched search token is longer than the configured `snippet_length` [#15358](https://github.com/statamic/cms/issues/15358) by @ryanmitchell
- Reset remaining CP statics between requests in long-lived processes [#15441](https://github.com/statamic/cms/issues/15441) by @petemolinero
- Fix Glide tag erroring when an asset cannot be resolved [#15360](https://github.com/statamic/cms/issues/15360) by @lazerg
- Load installed starter kit config files into the running app [#15353](https://github.com/statamic/cms/issues/15353) by @duncanmcclean
- Fix OAuth connections for Eloquent users [#15266](https://github.com/statamic/cms/issues/15266) by @FlxRobole
- Cache image extension support lookups [#15449](https://github.com/statamic/cms/issues/15449) by @daun
- Fix nocache region key collisions between pages [#15451](https://github.com/statamic/cms/issues/15451) by @duncanmcclean
- Fix error response codes sticking to later pages in long-lived processes [#15454](https://github.com/statamic/cms/issues/15454) by @petemolinero
- Fix stale static cache status on responses in long-lived processes [#15455](https://github.com/statamic/cms/issues/15455) by @petemolinero
- Keep augmentable tag results as objects inside Antlers interpolations [#15424](https://github.com/statamic/cms/issues/15424) by @duncanmcclean
- Show and keep a localized date in the control panel [#15453](https://github.com/statamic/cms/issues/15453) by @SUXUMI
- Debounce video fieldtype updates [#15456](https://github.com/statamic/cms/issues/15456) by @edalzell
- Respect the listing sort order when exporting form submissions [#15105](https://github.com/statamic/cms/issues/15105) by @aerni
- Use the resolved client IP in the `ip_address` protector [#15462](https://github.com/statamic/cms/issues/15462) by @jasonvarga
- Bump svgo from 3.3.4 to 3.3.5 [#15438](https://github.com/statamic/cms/issues/15438) by @dependabot



## 6.32.0 (2026-09-09)

### What's new
- Include Tag [#15182](https://github.com/statamic/cms/issues/15182) by @JohnathonKoster
- Add `tip` Alert variant [#15367](https://github.com/statamic/cms/issues/15367) by @joshuablum
- Add video asset extensions [#15378](https://github.com/statamic/cms/issues/15378) by @daun

### What's fixed
- Trim asset border in small spaces [#15348](https://github.com/statamic/cms/issues/15348) by @jaygeorge
- Fix taxonomy min_count parameter calculation [#15344](https://github.com/statamic/cms/issues/15344) by @ryanmitchell
- Fix "Can't clear fields on user when storing users in a database" [#15346](https://github.com/statamic/cms/issues/15346) by @ryanmitchell
- Add missing validation messages from laravel [#15345](https://github.com/statamic/cms/issues/15345) by @ryanmitchell
- Fix custom term templates on collection-scoped term URLs [#15351](https://github.com/statamic/cms/issues/15351) by @duncanmcclean
- Fix `whereDate()` and `whereTime()` when the app timezone is not UTC [#15338](https://github.com/statamic/cms/issues/15338) by @lazerg
- Honour the COMPOSER env var when locating composer.json and its lock file [#15362](https://github.com/statamic/cms/issues/15362) by @duncanmcclean
- Fix Antlers directives being ignored after multibyte text/escape sequences [#15374](https://github.com/statamic/cms/issues/15374) by @JohnathonKoster
- Fix Antlers interpolation selection [#15375](https://github.com/statamic/cms/issues/15375) by @JohnathonKoster
- Antlers Parser Performance Improvements [#15377](https://github.com/statamic/cms/issues/15377) by @JohnathonKoster
- Update npm dependencies [#15380](https://github.com/statamic/cms/issues/15380) by @jasonvarga
- Prevent server error when renaming asset that doesn't exist [#15340](https://github.com/statamic/cms/issues/15340) by @ryanmitchell
- Fix named slots rendering empty inside nested partials [#15341](https://github.com/statamic/cms/issues/15341) by @duncanmcclean
- Sort strings naturally [#15383](https://github.com/statamic/cms/issues/15383) by @duncanmcclean
- Reduce class autoloading during boot [#15381](https://github.com/statamic/cms/issues/15381) by @duncanmcclean
- Fix nested `<li>` in the CP nav [#15402](https://github.com/statamic/cms/issues/15402) by @bpmore
- Give modals a dialog role and accessible name [#15414](https://github.com/statamic/cms/issues/15414) by @lazerg
- Add a text alternative to the status indicator dot [#15413](https://github.com/statamic/cms/issues/15413) by @lazerg
- Fix ARIA roles on the combobox trigger [#15405](https://github.com/statamic/cms/issues/15405) by @lazerg
- Add alt to asset browser thumbnails [#15404](https://github.com/statamic/cms/issues/15404) by @bpmore
- Expose aria-sort on sortable listing column headers [#15403](https://github.com/statamic/cms/issues/15403) by @bpmore
- Increase the hit area of the breadcrumb options button [#15417](https://github.com/statamic/cms/issues/15417) by @lazerg
- Fix `page: 0` corrupting the collection tree in ReorderEntriesController [#15429](https://github.com/statamic/cms/issues/15429) by @jasonvarga
- Fix Composer script events crashing when locating composer.json [#15434](https://github.com/statamic/cms/issues/15434) by @jasonvarga
- Stop asset field controls overflowing in narrow fields [#15436](https://github.com/statamic/cms/issues/15436) by @lazerg
- Fix fields overflowing narrow groups [#15420](https://github.com/statamic/cms/issues/15420) by @eminos
- French translations [#15379](https://github.com/statamic/cms/issues/15379) by @ebeauchamps
- German Translations [#15339](https://github.com/statamic/cms/issues/15339) by @helloDanuk



## 6.31.0 (2026-09-01)

### What's new
- REST API: ping and sites endpoints [#15317](https://github.com/statamic/cms/issues/15317) by @jackmcdade
- REST API: collection, taxonomy, nav, and asset-container metadata [#15318](https://github.com/statamic/cms/issues/15318) by @jackmcdade
- REST API: honor fields param on entries and assets [#15319](https://github.com/statamic/cms/issues/15319) by @jackmcdade
- REST API: site query param and pagination link params [#15320](https://github.com/statamic/cms/issues/15320) by @jackmcdade
- REST API: resolve entries by slug [#15321](https://github.com/statamic/cms/issues/15321) by @jackmcdade
- Add icons to the Dictionary fieldtype [#15181](https://github.com/statamic/cms/issues/15181) by @edalzell
- Add extra sections with fields to existing fieldtypes [#13796](https://github.com/statamic/cms/issues/13796) by @nopticon
- Support for multiple conditions with the same target field [#14593](https://github.com/statamic/cms/issues/14593) by @godismyjudge95
- Added saveQuietly, deleteQuietly to CollectionTree [#14879](https://github.com/statamic/cms/issues/14879) by @CapitaineToinon

### What's fixed
- Prevent recache tokens from leaking into pagination URLs [#15314](https://github.com/statamic/cms/issues/15314) by @jackmcdade
- Use ->getAuthIdentifier() instead of ->id() [#15313](https://github.com/statamic/cms/issues/15313) by @Jade-GG
- Save asset folders on blur [#15309](https://github.com/statamic/cms/issues/15309) by @duncanmcclean
- Fix global set sites array being ordered by file modification time [#15298](https://github.com/statamic/cms/issues/15298) by @duncanmcclean
- Fixed php error if oauth is enabled and cp is on top level [#15296](https://github.com/statamic/cms/issues/15296) by @ccharz
- Keep crop copies in asset fields [#15284](https://github.com/statamic/cms/issues/15284) by @atirna
- Fix user wizard breaking when blueprint has conditional fields [#15324](https://github.com/statamic/cms/issues/15324) by @duncanmcclean
- Fix `startRegistration()` warning when registering passkeys [#15328](https://github.com/statamic/cms/issues/15328) by @duncanmcclean
- Prevent Bard sets from selecting form controls [#15327](https://github.com/statamic/cms/issues/15327) by @duncanmcclean
- Only add site view paths for directories that exist [#15325](https://github.com/statamic/cms/issues/15325) by @duncanmcclean
- Prevent deleted entries from being restored [#15310](https://github.com/statamic/cms/issues/15310) by @duncanmcclean
- Invalidate cached error responses instead of warming them [#15062](https://github.com/statamic/cms/issues/15062) by @duncanmcclean
- Make `Composer::isInstalled()` fail gracefully when the lock file is missing [#15333](https://github.com/statamic/cms/issues/15333) by @duncanmcclean
- Fix Combobox not displaying a selected option with a falsy value [#15037](https://github.com/statamic/cms/issues/15037) by @hastinbe
- Fix Glide throwing when proc_open is disabled [#15334](https://github.com/statamic/cms/issues/15334) by @jasonvarga
- Fix pagination warm failures reported against the wrong URL [#15279](https://github.com/statamic/cms/issues/15279) by @steveparks
- Generate the title as you type when using a title format [#15170](https://github.com/statamic/cms/issues/15170) by @duncanmcclean
- Ensure share_errors replaces CSRFs [#15265](https://github.com/statamic/cms/issues/15265) by @ryanmitchell
- Prefilled Alpine.js forms from field values [#14706](https://github.com/statamic/cms/issues/14706) by @godismyjudge95
- Tidy up login credential handling [#15335](https://github.com/statamic/cms/issues/15335) by @jasonvarga
- French translations [#15303](https://github.com/statamic/cms/issues/15303) by @ebeauchamps



## 6.30.0 (2026-08-28)

### What's new
- Allow addon settings blueprints to be registered lazily [#15286](https://github.com/statamic/cms/issues/15286) by @jasonvarga
- Add compact mode to the icon fieldtype [#15287](https://github.com/statamic/cms/issues/15287) by @jackmcdade

### What's fixed
- Multisite improve synced icons [#15275](https://github.com/statamic/cms/issues/15275) by @jaygeorge
- Return a copy from AugmentedEntry::date() instead of the entry's live instance [#15273](https://github.com/statamic/cms/issues/15273) by @marcorieser
- Fix nav:breadcrumbs including home when include_home is false [#15244](https://github.com/statamic/cms/issues/15244) by @wakqasahmed
- Fix calendar view for date fields using a format without time [#15246](https://github.com/statamic/cms/issues/15246) by @duncanmcclean
- Fix site URLs configured with Antlers being treated as external [#15250](https://github.com/statamic/cms/issues/15250) by @duncanmcclean
- Fix numbers being considered empty by field conditions [#15257](https://github.com/statamic/cms/issues/15257) by @duncanmcclean
- Skip two factor setup enforcement while impersonating [#15247](https://github.com/statamic/cms/issues/15247) by @duncanmcclean
- Fix item actions on the term edit page [#15290](https://github.com/statamic/cms/issues/15290) by @lazerg
- Multisite - Fix localization switch sending the browser to /entries/null [#15230](https://github.com/statamic/cms/issues/15230) by @jaygeorge
- Multisite - Fix unsynced fields after switching sites [#15267](https://github.com/statamic/cms/issues/15267) by @jaygeorge
- Fix video thumbnails showing as a broken image [#15291](https://github.com/statamic/cms/issues/15291) by @jaygeorge
- Align the maximum items badge to the top [#15299](https://github.com/statamic/cms/issues/15299) by @jaygeorge
- Rename Mounted Collection Edit link to List [#15301](https://github.com/statamic/cms/issues/15301) by @jackmcdade



## 6.29.0 (2026-08-25)

### What's new
- Add a way to opt out of popper z-index control [#15227](https://github.com/statamic/cms/issues/15227) by @jaygeorge
- Add a "compact mode" for the array fieldtype [#15219](https://github.com/statamic/cms/issues/15219) by @jaygeorge
- Let sites check in from CLI, scheduler, and front-end requests [#15208](https://github.com/statamic/cms/issues/15208) by @jackmcdade
- Add safe option to to_json modifier [#15260](https://github.com/statamic/cms/issues/15260) by @edalzell

### What's fixed
- Fix Antlers identifiers erroring before the parser has been resolved [#15221](https://github.com/statamic/cms/issues/15221) by @lazerg
- Support taggable comboboxes when `multiple` is false [#15064](https://github.com/statamic/cms/issues/15064) by @duncanmcclean
- Improve tooltips [#15211](https://github.com/statamic/cms/issues/15211) by @jaygeorge
- For links in tooltips, open them in a new tab if external [#15213](https://github.com/statamic/cms/issues/15213) by @jaygeorge
- Fix nocache TypeError when rendered outside a matched route [#15215](https://github.com/statamic/cms/issues/15215) by @lazerg
- Fix localized dates leaking into later template usages [#15224](https://github.com/statamic/cms/issues/15224) by @duncanmcclean
- Add missing tooltips to global header [#15234](https://github.com/statamic/cms/issues/15234) by @heidkaemper
- Augment nav blueprint fields onto manual-URL nav items [#15235](https://github.com/statamic/cms/issues/15235) by @lazerg
- Fix reordering a paginated orderable collection corrupting the tree [#15238](https://github.com/statamic/cms/issues/15238) by @marcorieser
- Fix nav entry links across sites losing their domain [#15239](https://github.com/statamic/cms/issues/15239) by @lazerg
- Ensure REST API authentication errors return consistent JSON [#15077](https://github.com/statamic/cms/issues/15077) by @daun
- Fix Link field's Asset mode height [#15242](https://github.com/statamic/cms/issues/15242) by @jackmcdade
- Encode asset URLs [#15146](https://github.com/statamic/cms/issues/15146) by @duncanmcclean
- Improve Asset fieldtype UI in smaller spaces [#15243](https://github.com/statamic/cms/issues/15243) by @jackmcdade
- Fix is_external for anchor, mailto and tel links in navs [#15082](https://github.com/statamic/cms/issues/15082) by @duncanmcclean
- Reduce publish form and Live Preview overhead [#15251](https://github.com/statamic/cms/issues/15251) by @jasonvarga
- Dedupe concurrent Control Panel asset requests [#15252](https://github.com/statamic/cms/issues/15252) by @jasonvarga
- Small PHP CP performance improvements and UTF-8 fix [#15254](https://github.com/statamic/cms/issues/15254) by @jasonvarga
- Bard server-side performance improvements [#15258](https://github.com/statamic/cms/issues/15258) by @jasonvarga
- Memoize the Replicator flattened sets config Blink key [#15259](https://github.com/statamic/cms/issues/15259) by @jasonvarga
- Resolve NoCache session via app() in StaticCaching hydrated callback [#15256](https://github.com/statamic/cms/issues/15256) by @petemolinero
- Memoize resolved field conditions [#15262](https://github.com/statamic/cms/issues/15262) by @jasonvarga
- Only generate Bard's HTML when reading time is enabled [#15263](https://github.com/statamic/cms/issues/15263) by @jasonvarga
- Avoid layout thrashing from Reka's aria-label fallback [#15264](https://github.com/statamic/cms/issues/15264) by @jasonvarga



## 6.28.0 (2026-08-19)

### What's new
- Configurable live preview debounce duration [#15150](https://github.com/statamic/cms/issues/15150) by @FlxRobole
- Allow multi-column config layout in user globals [#14994](https://github.com/statamic/cms/issues/14994) by @daun
- Add option to reserve field space [#14655](https://github.com/statamic/cms/issues/14655) by @jaygeorge

### What's fixed
- Fix save button hanging forever when a save hook fails [#15194](https://github.com/statamic/cms/issues/15194) by @jasonvarga
- Allow unique rule validation messages to be overridden at the app level [#15197](https://github.com/statamic/cms/issues/15197) by @duncanmcclean
- Deprecate the `theme` tag [#15200](https://github.com/statamic/cms/issues/15200) by @duncanmcclean
- Return the fallback when reading a file from a disk that throws [#15185](https://github.com/statamic/cms/issues/15185) by @duncanmcclean
- Fix ensuring config on fields from imported fieldsets [#15187](https://github.com/statamic/cms/issues/15187) by @duncanmcclean
- Don't save group-inherited roles as explicit roles [#15188](https://github.com/statamic/cms/issues/15188) by @duncanmcclean
- Fix `uri` index for new entries in orderable collections [#15189](https://github.com/statamic/cms/issues/15189) by @duncanmcclean
- Give nested sets and rows new ids when duplicating [#15190](https://github.com/statamic/cms/issues/15190) by @duncanmcclean
- Multisite improvements - entry vs global [#15191](https://github.com/statamic/cms/issues/15191) by @jaygeorge
- Multisite - turn stacked sites into a table view for larger viewports [#15202](https://github.com/statamic/cms/issues/15202) by @jaygeorge
- Fix Checkbox & Radio label click capturing and useId prop binding [#15139](https://github.com/statamic/cms/issues/15139) by @ibrokemycomputer
- Fix toasts being replayed on partial reloads [#15210](https://github.com/statamic/cms/issues/15210) by @heidkaemper
- Resolve dictionary fieldtype permissions via the CP guard [#15209](https://github.com/statamic/cms/issues/15209) by @duncanmcclean
- Improve info icons in grid headers [#15218](https://github.com/statamic/cms/issues/15218) by @jaygeorge
- Allow Inertia v3 alongside v2 [#15065](https://github.com/statamic/cms/issues/15065) by @duncanmcclean
- French translations [#15193](https://github.com/statamic/cms/issues/15193) by @ebeauchamps
- Add Italian translations [#15195](https://github.com/statamic/cms/issues/15195) by @sbellesis



## 6.27.2 (2026-08-12)

### What's fixed
- Hash URL in static caching lock key [#15061](https://github.com/statamic/cms/issues/15061) by @david-windsock
- Tighten get modifier [#15138](https://github.com/statamic/cms/issues/15138) by @jasonvarga
- Harden SVG sanitization [#15137](https://github.com/statamic/cms/issues/15137) by @jasonvarga
- Fix CP nav breaking when a form has no title [#15144](https://github.com/statamic/cms/issues/15144) by @jasonvarga
- Fix template scanning on Windows junctions [#15145](https://github.com/statamic/cms/issues/15145) by @jasonvarga
- Tighten Antlers variable path resolution [#15154](https://github.com/statamic/cms/issues/15154) by @jasonvarga
- Fix page tree border radius [#15157](https://github.com/statamic/cms/issues/15157) by @jaygeorge
- Some CSS rendering performance optimisations [#15156](https://github.com/statamic/cms/issues/15156) by @jaygeorge
- Update `extraValues` state in `PublishContainer` when prop is updated [#15159](https://github.com/statamic/cms/issues/15159) by @duncanmcclean
- Resolve `@statamic/cms` types under legacy module resolution [#15160](https://github.com/statamic/cms/issues/15160) by @duncanmcclean
- Respect collection permissions in the navigation page selector [#15163](https://github.com/statamic/cms/issues/15163) by @jasonvarga
- Fix non-localizable button group fields being editable in localizations [#15151](https://github.com/statamic/cms/issues/15151) by @lazerg
- Serve HEAD requests from the static cache [#15168](https://github.com/statamic/cms/issues/15168) by @lazerg
- Make form email view fields clearable [#15167](https://github.com/statamic/cms/issues/15167) by @lazerg
- Optimize site loading with hundreds of sites [#14988](https://github.com/statamic/cms/issues/14988) by @lazerg
- Use a unique temporary path when reading image attributes [#15171](https://github.com/statamic/cms/issues/15171) by @duncanmcclean
- Keep marked and DOMPurify out of the front-end helpers bundle [#15174](https://github.com/statamic/cms/issues/15174) by @lazerg
- Add min and max validation rules when configured as zero [#15175](https://github.com/statamic/cms/issues/15175) by @duncanmcclean
- Fix count() TypeError when entries collections config is a string [#15177](https://github.com/statamic/cms/issues/15177) by @jackmcdade
- Bump pdfjs-dist from 5.6.205 to 6.2.108 [#15141](https://github.com/statamic/cms/issues/15141) by @dependabot
- Bump the npm_and_yarn group across 1 directory with 2 updates [#15153](https://github.com/statamic/cms/issues/15153) by @dependabot



## 6.27.1 (2026-08-07)

### What's fixed
- Fix hidden fieldtypes ignoring their field conditions [#15132](https://github.com/statamic/cms/issues/15132) by @lazerg
- Fix users select dropdown not searching by email [#15128](https://github.com/statamic/cms/issues/15128) by @edalzell
- Exclude private (`$__`) variables from cache context to resolve serialization exception [#15130](https://github.com/statamic/cms/issues/15130) by @martyf
- Fix Combobox trigger classes not reacting to prop changes [#15133](https://github.com/statamic/cms/issues/15133) by @duncanmcclean
- Reset memoized Stache state between jobs instead of disabling it process-wide [#15126](https://github.com/statamic/cms/issues/15126) by @edalzell
- Fall back to the default site when `sites.yaml` is empty [#15135](https://github.com/statamic/cms/issues/15135) by @lazerg
- Prevent reordering from showing a false badge on the filter button [#15079](https://github.com/statamic/cms/issues/15079) by @lazerg



## 6.27.0 (2026-08-05)

### What's new
- Add config to disable `HandleEntrySchedule` job [#15103](https://github.com/statamic/cms/issues/15103) by @duncanmcclean
- Ability to configure search index update job timeout [#15093](https://github.com/statamic/cms/issues/15093) by @edalzell
- Add config for textarea fieldtype rows [#15100](https://github.com/statamic/cms/issues/15100) by @jackmcdade
- Export Inertia's `usePage` composable via `@statamic/cms/inertia` [#15123](https://github.com/statamic/cms/issues/15123) by @duncanmcclean

### What's fixed
- Prevent errors when Stache indexes contain keys without files [#15052](https://github.com/statamic/cms/issues/15052) by @joshuablum
- Handle download responses in Inertia requests [#15050](https://github.com/statamic/cms/issues/15050) by @duncanmcclean
- Prevent bogus content when dragging inside a node-selected Bard set [#15049](https://github.com/statamic/cms/issues/15049) by @duncanmcclean
- Use correct types in Tags class [#15059](https://github.com/statamic/cms/issues/15059) by @daun
- Use correct parameter name in Scope class [#15060](https://github.com/statamic/cms/issues/15060) by @daun
- Resolve delete redirects from the configured CP route [#15107](https://github.com/statamic/cms/issues/15107) by @lazerg
- Ensure fields are added to the first section of a tab instead of the last [#15091](https://github.com/statamic/cms/issues/15091) by @mynetx
- Stop re-checking index existence on every Algolia write [#15090](https://github.com/statamic/cms/issues/15090) by @edalzell
- Add autocomplete attribute to confirm password screen [#15101](https://github.com/statamic/cms/issues/15101) by @mytchallb
- Bundle Control Panel icons into a single chunk [#15112](https://github.com/statamic/cms/issues/15112) by @duncanmcclean
- Fix Outpost rate limiting [#15114](https://github.com/statamic/cms/issues/15114) by @duncanmcclean
- Don't navigate between assets when typing in a field [#15111](https://github.com/statamic/cms/issues/15111) by @duncanmcclean
- Fall back to default site on password-protected sites [#15086](https://github.com/statamic/cms/issues/15086) by @daun
- Revert throw on mixed pipe/shorthand modifier syntax [#15073](https://github.com/statamic/cms/issues/15073) by @marcorieser
- Remove stale `@param` from `wildcard()` docblocks [#15119](https://github.com/statamic/cms/issues/15119) by @darkdi
- Fix `@param` names that do not match the signatures [#15120](https://github.com/statamic/cms/issues/15120) by @darkdi
- Only preload meta for the selected link type [#15113](https://github.com/statamic/cms/issues/15113) by @duncanmcclean
- Prevent blueprint field rows from overflowing [#15122](https://github.com/statamic/cms/issues/15122) by @duncanmcclean
- Move testing traits into `Statamic\Testing\Concerns` [#15115](https://github.com/statamic/cms/issues/15115) by @duncanmcclean
- Use standard console output helpers in commands [#15092](https://github.com/statamic/cms/issues/15092) by @duncanmcclean
- Fix Eloquent user data setting roles and groups as model attributes [#15125](https://github.com/statamic/cms/issues/15125) by @lazerg
- Fix Link fieldtype preventing Cmd+S keyboard shortcut in Entry mode [#14986](https://github.com/statamic/cms/issues/14986) by @lazerg
- French translations [#15094](https://github.com/statamic/cms/issues/15094) by @ebeauchamps
- Fix typo in Dutch translation for 'Move to Folder' [#15121](https://github.com/statamic/cms/issues/15121) by @Skullsneeze
- Bump the github-actions group across 1 directory with 2 updates [#15080](https://github.com/statamic/cms/issues/15080) by @dependabot
- Bump svgo from 3.3.3 to 3.3.4 [#15071](https://github.com/statamic/cms/issues/15071) by @dependabot
- Bump the npm_and_yarn group across 1 directory with 4 updates [#15110](https://github.com/statamic/cms/issues/15110) by @dependabot



## 6.26.0 (2026-07-21)

### What's new
- Add support for custom link types [#15004](https://github.com/statamic/cms/issues/15004) by @duncanmcclean
- Add support for public dictionaries [#15029](https://github.com/statamic/cms/issues/15029) by @duncanmcclean

### What's fixed
- Harmonize label customization config text [#15034](https://github.com/statamic/cms/issues/15034) by @duncanmcclean
- Fix Custom Invalidator background recache [#15031](https://github.com/statamic/cms/issues/15031) by @marcorieser
- Fix grid min_rows breaking CP navigation [#15033](https://github.com/statamic/cms/issues/15033) by @duncanmcclean
- Do not hide the primary save button for mobile [#15041](https://github.com/statamic/cms/issues/15041) by @jaygeorge
- Show an entry selector when filtering by an entries field [#15043](https://github.com/statamic/cms/issues/15043) by @duncanmcclean
- Fix customized listing columns being overridden by default preferences [#15040](https://github.com/statamic/cms/issues/15040) by @mynetx
- Fix origin() on null when fetching nav tree with origin_id field [#15042](https://github.com/statamic/cms/issues/15042) by @duncanmcclean
- Pass field prefix to custom conditions [#15044](https://github.com/statamic/cms/issues/15044) by @duncanmcclean
- Ensure application cache honours static_cache store [#15045](https://github.com/statamic/cms/issues/15045) by @ryanmitchell
- German translations [#15036](https://github.com/statamic/cms/issues/15036) by @helloDanuk
- Bump the github-actions group with 2 updates [#15032](https://github.com/statamic/cms/issues/15032) by @dependabot
- Bump axios from 1.16.0 to 1.18.1 [#15038](https://github.com/statamic/cms/issues/15038) by @dependabot



## 6.25.0 (2026-07-17)

### What's new
- Allow taxonomy create button customization [#14997](https://github.com/statamic/cms/issues/14997) by @efc
- Make Files fieldtype temporary upload storage configurable [#14733](https://github.com/statamic/cms/issues/14733) by @duncanmcclean
- Support Glide 4 and Intervention Image 4 [#15019](https://github.com/statamic/cms/issues/15019) by @joshuablum

### What's fixed
- Hide permissions covered by a broader permission [#14970](https://github.com/statamic/cms/issues/14970) by @jasonvarga
- Prevent vertical focus clipping on listing pages [#14978](https://github.com/statamic/cms/issues/14978) by @jaygeorge
- Fix Control Panel not scrolling to top on navigation [#14965](https://github.com/statamic/cms/issues/14965) by @duncanmcclean
- Fix video thumbnail generation logging an error on success [#14971](https://github.com/statamic/cms/issues/14971) by @lazerg
- Preserve unregistered permissions when saving a role [#14975](https://github.com/statamic/cms/issues/14975) by @jasonvarga
- Use form handle in key [#14974](https://github.com/statamic/cms/issues/14974) by @edalzell
- Improve recursive behavior when using route data in computed values [#11855](https://github.com/statamic/cms/issues/11855) by @JohnathonKoster
- Fix global variables being lost when migrated alongside addon update scripts [#14963](https://github.com/statamic/cms/issues/14963) by @duncanmcclean
- Fix filter badge showing the term title in the wrong site [#14973](https://github.com/statamic/cms/issues/14973) by @lazerg
- Pass the configured index name to the search insert job [#14949](https://github.com/statamic/cms/issues/14949) by @ajnsn
- Hide unauthorized sections in nav [#14990](https://github.com/statamic/cms/issues/14990) by @lazerg
- Fix English CP locale showing fallback locale translations [#15000](https://github.com/statamic/cms/issues/15000) by @jasonvarga
- Fix performance issue when duplicating entries in large collections [#14995](https://github.com/statamic/cms/issues/14995) by @duncanmcclean
- Update site:clear config stubs to match current defaults [#14991](https://github.com/statamic/cms/issues/14991) by @lazerg
- Fix error on out-of-range pagination page number [#14981](https://github.com/statamic/cms/issues/14981) by @mynetx
- Fix malformed URLs with duplicate leading slashes resolving to home page [#14982](https://github.com/statamic/cms/issues/14982) by @lazerg
- Throw parser error when mixing pipe and shorthand modifier syntax [#14892](https://github.com/statamic/cms/issues/14892) by @marcorieser
- Fix link fieldtype ignoring sometimes validator [#14985](https://github.com/statamic/cms/issues/14985) by @lazerg
- Fix range date fields ignoring the configured timezone on save [#15001](https://github.com/statamic/cms/issues/15001) by @lazerg
- Fix stache:refresh flattening structured collection trees [#15003](https://github.com/statamic/cms/issues/15003) by @mynetx
- Fix save crash after deleting a Bard set containing a hidden field [#15008](https://github.com/statamic/cms/issues/15008) by @werner-freytag
- Update link to permission docs [#15012](https://github.com/statamic/cms/issues/15012) by @duncanmcclean
- Fix nested Bard data loss when reordering sets [#15013](https://github.com/statamic/cms/issues/15013) by @mynetx
- Fix toasts breaking when sessions are serialized as JSON [#15015](https://github.com/statamic/cms/issues/15015) by @mynetx
- Fix runtime assignment in a partial blanking a later partial's slot [#15014](https://github.com/statamic/cms/issues/15014) by @mynetx
- Fix Replicator field labels hidden when nested in Grid [#14987](https://github.com/statamic/cms/issues/14987) by @lazerg
- Fix blueprint assignment of entries using custom entry class [#15017](https://github.com/statamic/cms/issues/15017) by @daun
- Fix session-expiry modals being dismissible and silently re-extending sessions [#15020](https://github.com/statamic/cms/issues/15020) by @jasonvarga
- Fix validation rules being lost when saving without pressing enter [#15022](https://github.com/statamic/cms/issues/15022) by @mynetx
- Fix search:update ignoring the index argument when index names are customized [#15024](https://github.com/statamic/cms/issues/15024) by @edalzell
- Fix errors rendering blueprints & publish components when logged out [#15027](https://github.com/statamic/cms/issues/15027) by @duncanmcclean
- Fix control panel text direction on RTL sites [#15023](https://github.com/statamic/cms/issues/15023) by @jasonvarga
- Bump ws from 8.20.0 to 8.21.1 [#15011](https://github.com/statamic/cms/issues/15011) by @dependabot



## 6.24.2 (2026-07-08)

### What's fixed
- Convert date bindings to app timezone in raw SQL dump [#14937](https://github.com/statamic/cms/issues/14937) by @marcorieser
- Fix errors when a structure tree contains a null item [#14941](https://github.com/statamic/cms/issues/14941) by @mynetx
- Fix timezone handling in `whereDate` and `whereTime` [#14940](https://github.com/statamic/cms/issues/14940) by @marcorieser
- Fix dictionary single-select showing the raw id instead of the label [#14935](https://github.com/statamic/cms/issues/14935) by @mynetx
- Do not set the Inertia root view globally [#14942](https://github.com/statamic/cms/issues/14942) by @lazerg
- Fix asset filters not applying the first time [#14943](https://github.com/statamic/cms/issues/14943) by @duncanmcclean
- Prevent the focus box on filters from being clipped [#14953](https://github.com/statamic/cms/issues/14953) by @jaygeorge
- Fix incorrect update badges in the Control Panel updater [#14890](https://github.com/statamic/cms/issues/14890) by @aaronbushnell
- Fix global variable references not resolving through the data repository [#14938](https://github.com/statamic/cms/issues/14938) by @lazerg
- Tighten front-end form upload validation [#14958](https://github.com/statamic/cms/issues/14958) by @jasonvarga
- Escape submitted values in automagic email [#14959](https://github.com/statamic/cms/issues/14959) by @jasonvarga
- Fix broken asset reference when discarding a duplicate upload [#14947](https://github.com/statamic/cms/issues/14947) by @lazerg
- Fix relationship-based fields showing raw ids after saving [#14948](https://github.com/statamic/cms/issues/14948) by @mynetx
- Fix Bard set disappearing after save [#14956](https://github.com/statamic/cms/issues/14956) by @eminos



## 6.24.1 (2026-07-03)

### What's fixed
- Do not show a disabled cursor for start/end of pagination [#14921](https://github.com/statamic/cms/issues/14921) by @jaygeorge
- Fix Bard link entry selector not showing pre-selected entry [#14917](https://github.com/statamic/cms/issues/14917) by @duncanmcclean
- Fix required validation on empty code fields [#14918](https://github.com/statamic/cms/issues/14918) by @duncanmcclean
- Fix fieldtype picker showing wrong list after switching blueprint modes [#14919](https://github.com/statamic/cms/issues/14919) by @duncanmcclean
- Fix roles/groups select being empty for non-super users [#14889](https://github.com/statamic/cms/issues/14889) by @mynetx
- Fix Glide route double slash for path-prefixed sites [#14908](https://github.com/statamic/cms/issues/14908) by @lwekuiper
- Fix amber and default badge button hover background shade [#14924](https://github.com/statamic/cms/issues/14924) by @lazerg
- Default the create user wizard super toggle to false [#14927](https://github.com/statamic/cms/issues/14927) by @stoffelio
- Fix progress bar triggering excessive recursion [#14931](https://github.com/statamic/cms/issues/14931) by @jasonvarga
- French translations [#14926](https://github.com/statamic/cms/issues/14926) by @ebeauchamps



## 6.24.0 (2026-07-01)

### What's new
- OAuth Improvements [#14899](https://github.com/statamic/cms/issues/14899) by @jasonvarga
- Add JSON language modes to code editor [#14904](https://github.com/statamic/cms/issues/14904) by @daun

### What's fixed
- Remove `v6.` subdomain from documentation links [#14870](https://github.com/statamic/cms/issues/14870) by @duncanmcclean
- Define emits in `PublishActions` component [#14872](https://github.com/statamic/cms/issues/14872) by @duncanmcclean
- Style the list of blueprints as badges instead, improving legibility [#14878](https://github.com/statamic/cms/issues/14878) by @jaygeorge
- Prevent browser re-sort of dictionary options with integer keys [#14875](https://github.com/statamic/cms/issues/14875) by @helloiamlukas
- Improve the customize columns button layout so it no longer clashes with overflowing filters [#14885](https://github.com/statamic/cms/issues/14885) by @jaygeorge
- Fix kebab-cased props not binding on Blade components in Antlers [#14891](https://github.com/statamic/cms/issues/14891) by @marcorieser
- Tolerate a folded X-Statamic-Pagination header when warming [#14882](https://github.com/statamic/cms/issues/14882) by @mynetx
- Fix icon fieldtype error when stored icon is missing [#14881](https://github.com/statamic/cms/issues/14881) by @mynetx
- Fix user wizard authorization check [#14905](https://github.com/statamic/cms/issues/14905) by @jasonvarga
- Pass active query scope handles to relationship index scopes [#14883](https://github.com/statamic/cms/issues/14883) by @mynetx
- Fix nav authorization checks [#14906](https://github.com/statamic/cms/issues/14906) by @jasonvarga
- Fix stale Stache entry order when reordering structured collection [#14896](https://github.com/statamic/cms/issues/14896) by @joshuablum
- Tighten up dynamic method resolution [#14911](https://github.com/statamic/cms/issues/14911) by @jasonvarga
- Bump actions/checkout from 6.0.3 to 7.0.0 in the github-actions group [#14894](https://github.com/statamic/cms/issues/14894) by @dependabot



## 6.23.0 (2026-06-23)

### What's new
- Add explicit `package` param to the `installed` tag [#14858](https://github.com/statamic/cms/issues/14858) by @daun

### What's fixed
- Prevent rare case of the container scrolling when focusing on the container [#14854](https://github.com/statamic/cms/issues/14854) by @jaygeorge
- Handle linked field comboboxes when the text is long [#14863](https://github.com/statamic/cms/issues/14863) by @jaygeorge
- Prevent the link field group from exceeding 50% of the container [#14864](https://github.com/statamic/cms/issues/14864) by @jaygeorge
- Apply as-config prop to top-level container only [#14855](https://github.com/statamic/cms/issues/14855) by @daun
- Hide "Live Preview" button while live preview is active [#14866](https://github.com/statamic/cms/issues/14866) by @duncanmcclean
- French translations [#14856](https://github.com/statamic/cms/issues/14856) by @ebeauchamps



## 6.22.0 (2026-06-19)

### What's new
- Chips [#14766](https://github.com/statamic/cms/issues/14766) by @jaygeorge
- Crop images server-side [#14841](https://github.com/statamic/cms/issues/14841) by @jasonvarga

### What's fixed
- Give precognitive form requests a separate rate limit bucket [#14810](https://github.com/statamic/cms/issues/14810) by @jasonvarga
- Fix nested Bard data loss when editing a set [#14808](https://github.com/statamic/cms/issues/14808) by @joshuablum
- Always render Control Panel exceptions as JSON for XHR requests [#14812](https://github.com/statamic/cms/issues/14812) by @jasonvarga
- Make the whole radio/checkbox item clickable [#14821](https://github.com/statamic/cms/issues/14821) by @duncanmcclean
- Fix mobile nav button failing [#14673](https://github.com/statamic/cms/issues/14673) by @jaygeorge
- Render asset editor video player with dimensions [#14813](https://github.com/statamic/cms/issues/14813) by @daun
- Handle external links in empty-state component [#14814](https://github.com/statamic/cms/issues/14814) by @daun
- Fix inconsistent dark mode text colours [#14830](https://github.com/statamic/cms/issues/14830) by @jaygeorge
- Autopopulate email on password reset form [#14834](https://github.com/statamic/cms/issues/14834) by @jackmcdade
- Avoid loading the revisions store when finding a working copy [#14847](https://github.com/statamic/cms/issues/14847) by @jasonvarga
- Retain current tab hash in URL when switching localization [#14846](https://github.com/statamic/cms/issues/14846) by @duncanmcclean
- Translate untranslated CP page titles [#14848](https://github.com/statamic/cms/issues/14848) by @jasonvarga
- Don't show selection checkboxes when bulk actions are disabled [#14850](https://github.com/statamic/cms/issues/14850) by @jasonvarga
- Avoid widget table overflow [#14851](https://github.com/statamic/cms/issues/14851) by @daun
- German translations [#14818](https://github.com/statamic/cms/issues/14818) by @helloDanuk
- Bump the github-actions group with 2 updates [#14817](https://github.com/statamic/cms/issues/14817) by @dependabot
- Bump vite from 8.0.7 to 8.0.16 [#14824](https://github.com/statamic/cms/issues/14824) by @dependabot
- Bump form-data from 4.0.5 to 4.0.6 [#14825](https://github.com/statamic/cms/issues/14825) by @dependabot
- Bump markdown-it from 14.1.1 to 14.2.0 [#14827](https://github.com/statamic/cms/issues/14827) by @dependabot
- Bump dompurify from 3.4.0 to 3.4.9 [#14826](https://github.com/statamic/cms/issues/14826) by @dependabot
- Bump esbuild and storybook [#14828](https://github.com/statamic/cms/issues/14828) by @dependabot
- Bump dompurify from 3.4.9 to 3.4.11 in the npm_and_yarn group across 1 directory [#14845](https://github.com/statamic/cms/issues/14845) by @dependabot



## 6.21.0 (2026-06-10)

### What's new
- Add default sorting support for taxonomies [#14772](https://github.com/statamic/cms/issues/14772) by @finnjsmith
- Add default initial option configuration option for Link fieldtype [#14698](https://github.com/statamic/cms/issues/14698) by @martyf
- Add `exclude` param to stache commands [#14788](https://github.com/statamic/cms/issues/14788) by @edalzell

### What's fixed
- Fix Modify::__toString() throwing TypeError for non-string scalar values [#14674](https://github.com/statamic/cms/issues/14674) by @VerburgtJimmy
- Speed up Stache warming for large structured collections [#14781](https://github.com/statamic/cms/issues/14781) by @o1y
- Implement permissions cache on eloquent users [#14661](https://github.com/statamic/cms/issues/14661) by @ryanmitchell
- Adjust listing skeleton to match configured features [#14796](https://github.com/statamic/cms/issues/14796) by @daun
- Fix docs for `Listing` component [#14798](https://github.com/statamic/cms/issues/14798) by @duncanmcclean
- Don't reserve space when a field's display label is hidden [#14803](https://github.com/statamic/cms/issues/14803) by @jasonvarga
- Bump web-auth/webauthn-lib to ^5.3.0 [#14727](https://github.com/statamic/cms/issues/14727) by @sstraakenbroek
- Prevent overlapping git commit jobs [#14672](https://github.com/statamic/cms/issues/14672) by @aerni
- French translations [#14789](https://github.com/statamic/cms/issues/14789) by @ebeauchamps



## 6.20.3 (2026-06-08)

### What's fixed
- Trigger the grid table mode at lower viewports because it's more useful [#14792](https://github.com/statamic/cms/issues/14792) by @jaygeorge
- Fix permission for Live Preview [#14791](https://github.com/statamic/cms/issues/14791) by @jasonvarga



## 6.20.2 (2026-06-05)

### What's fixed
- Fix GraphiQL [#14770](https://github.com/statamic/cms/issues/14770) by @joshuablum
- Fix TypeError when elevated_session_duration is a string [#14771](https://github.com/statamic/cms/issues/14771) by @duncanmcclean
- Fix asset selection in Markdown fieldtype [#14715](https://github.com/statamic/cms/issues/14715) by @duncanmcclean
- Fix configure navs permission not working properly [#14775](https://github.com/statamic/cms/issues/14775) by @joshuablum
- Resolve Entry::descendants() N+1 query [#14773](https://github.com/statamic/cms/issues/14773) by @SteveEdson
- Fix asset editor prev/next buttons and "Edit Image" button in Bard [#14728](https://github.com/statamic/cms/issues/14728) by @joshuablum
- Apply regenerate handle pattern for replicator sections [#14745](https://github.com/statamic/cms/issues/14745) by @jaygeorge
- Fix static cache invalidation stripping trailing slashes [#14713](https://github.com/statamic/cms/issues/14713) by @duncanmcclean
- Add impersonation permission description [#14776](https://github.com/statamic/cms/issues/14776) by @jasonvarga
- Fix field filters returning all results when filtering by 0 [#14747](https://github.com/statamic/cms/issues/14747) by @joshuablum
- Render PDF viewer pages lazily [#14764](https://github.com/statamic/cms/issues/14764) by @daun
- Add support for Collection in last modifier [#14778](https://github.com/statamic/cms/issues/14778) by @JonKaric
- Fix share_errors breaking nocache regions on error responses [#14780](https://github.com/statamic/cms/issues/14780) by @joshuablum
- Fix date picker inconsistencies [#14732](https://github.com/statamic/cms/issues/14732) by @jaygeorge
- Avoid version inertia prop [#14783](https://github.com/statamic/cms/issues/14783) by @jasonvarga



## 6.20.1 (2026-06-02)

### What's fixed
- Avoid crop aspect ratios select being truncated [#14712](https://github.com/statamic/cms/issues/14712) by @duncanmcclean
- Stop excessive logging of `ElevatedSessionAuthorizationException` [#14725](https://github.com/statamic/cms/issues/14725) by @joshuablum
- Remove `pt-4` as the default padding for a Group fieldtype [#14708](https://github.com/statamic/cms/issues/14708) by @martyf
- Fix `Cached Pages` count for multi-site setups [#14726](https://github.com/statamic/cms/issues/14726) by @joshuablum
- Hash URL in static caching lock key [#14716](https://github.com/statamic/cms/issues/14716) by @duncanmcclean
- Fix entry revision localizations to filter unauthorized sites [#14714](https://github.com/statamic/cms/issues/14714) by @duncanmcclean
- Date scrollbar fix [#14730](https://github.com/statamic/cms/issues/14730) by @jaygeorge
- Remove custom scrollbar from date fields [#14731](https://github.com/statamic/cms/issues/14731) by @jaygeorge
- Fix form box-shadows being clipped by expanding/collapsing sections [#14736](https://github.com/statamic/cms/issues/14736) by @jaygeorge
- Improve modal text formatting and dark mode background [#14740](https://github.com/statamic/cms/issues/14740) by @jaygeorge
- Handle replicator handle overflow [#14746](https://github.com/statamic/cms/issues/14746) by @jaygeorge
- More elegantly mask horizontal overflow for sets [#14753](https://github.com/statamic/cms/issues/14753) by @jaygeorge
- Improve collapsible section trigger [#14758](https://github.com/statamic/cms/issues/14758) by @jaygeorge
- Fix asset fieldtype icon [#14720](https://github.com/statamic/cms/issues/14720) by @jasonvarga
- Escape formula characters in form submission CSV exports [#14760](https://github.com/statamic/cms/issues/14760) by @jasonvarga
- Harden remote URL validation [#14761](https://github.com/statamic/cms/issues/14761) by @jasonvarga
- Scope shared static cache errors to sites [#14763](https://github.com/statamic/cms/issues/14763) by @joshuablum
- Fix `share_errors` breaking nocache regions on successful responses [#14729](https://github.com/statamic/cms/issues/14729) by @joshuablum
- Truncate full measure static cache files before writing [#14755](https://github.com/statamic/cms/issues/14755) by @joshuablum
- Fix `current` augmentation handling in users fieldtype [#14724](https://github.com/statamic/cms/issues/14724) by @joshuablum
- Fix clipboard pasting of validation rules [#14754](https://github.com/statamic/cms/issues/14754) by @joshuablum
- Fix Bard/Link Blink cache type collision [#14739](https://github.com/statamic/cms/issues/14739) by @simonerd
- French translations [#14738](https://github.com/statamic/cms/issues/14738) by @ebeauchamps
- Bump zizmorcore/zizmor-action from 0.5.3 to 0.5.6 in the github-actions group [#14722](https://github.com/statamic/cms/issues/14722) by @dependabot
- Bump qs from 6.15.0 to 6.15.2 [#14721](https://github.com/statamic/cms/issues/14721) by @dependabot
- Bump js-cookie from 3.0.5 to 3.0.7 [#14705](https://github.com/statamic/cms/issues/14705) by @dependabot
- Bump league/csv [#14768](https://github.com/statamic/cms/issues/14768) by @jasonvarga



## 6.20.0 (2026-05-22)

### What's new
- Date picker today shortcut [#14651](https://github.com/statamic/cms/issues/14651) by @jaygeorge
- When enabling Pro, prompts for license key [#14686](https://github.com/statamic/cms/issues/14686) by @jackmcdade
- Include `is_pdf` in augmented asset data [#14699](https://github.com/statamic/cms/issues/14699) by @jacksleight

### What's fixed
- Make active nav anchor position more accurate [#14675](https://github.com/statamic/cms/issues/14675) by @jaygeorge
- Don't show unsaved changes warning when switching tabs [#14678](https://github.com/statamic/cms/issues/14678) by @jasonvarga
- Better collapsible sections [#14679](https://github.com/statamic/cms/issues/14679) by @jaygeorge
- Swap image dimensions when EXIF orientation indicates a 90° rotation [#14685](https://github.com/statamic/cms/issues/14685) by @jasonvarga
- Hook up "Add Row" config for List fields [#14689](https://github.com/statamic/cms/issues/14689) by @jackmcdade
- Harden `DataCollection` sort value resolution [#14693](https://github.com/statamic/cms/issues/14693) by @duncanmcclean
- Fix token path traversal [#14700](https://github.com/statamic/cms/issues/14700) by @duncanmcclean
- Authorize relationship fieldtype data [#14718](https://github.com/statamic/cms/issues/14718) by @jasonvarga
- Relationship UI adjustments [#14719](https://github.com/statamic/cms/issues/14719) by @jasonvarga
- Update Italian translations [#14683](https://github.com/statamic/cms/issues/14683) by @sbellesis
- French translations [#14680](https://github.com/statamic/cms/issues/14680) by @ebeauchamps
- Bump shivammathur/setup-php from 2.37.0 to 2.37.1 in the github-actions group [#14682](https://github.com/statamic/cms/issues/14682) by @dependabot



## 6.19.0 (2026-05-13)

### What's new
- Show crop dimensions in the crop editor [#14654](https://github.com/statamic/cms/issues/14654) by @jasonvarga
- Add configurable `@blueprint` template base path [#11632](https://github.com/statamic/cms/issues/11632) by @o1y
- Add Blade field templates for `statamic-forms` publish command [#14639](https://github.com/statamic/cms/issues/14639) by @martyf

### What's fixed
- Fix layout shift in Entries Fieldtype mode switcher [#14646](https://github.com/statamic/cms/issues/14646) by @jackmcdade
- Fix `/index.php` request poisoning `Site::absoluteUrl` [#14647](https://github.com/statamic/cms/issues/14647) by @jasonvarga
- Remove `overscroll-behavior-x: contain` on panels [#14642](https://github.com/statamic/cms/issues/14642) by @jaygeorge
- Fix `nav:breadcrumbs` for multi-site [#13789](https://github.com/statamic/cms/issues/13789) by @nopticon
- Fix date time overflow [#14652](https://github.com/statamic/cms/issues/14652) by @jaygeorge
- Fix scrollbars showing all the time on the calendar view [#14653](https://github.com/statamic/cms/issues/14653) by @jaygeorge
- Fix grid header overlapping nav [#14640](https://github.com/statamic/cms/issues/14640) by @wiktorm12
- Collapse equal range endpoints in NumberFormatter [#14657](https://github.com/statamic/cms/issues/14657) by @jasonvarga
- Don't show Visit URL for terms that aren't routable [#14658](https://github.com/statamic/cms/issues/14658) by @edalzell
- Cap CP `perPage` query parameter to configured ceiling [#14668](https://github.com/statamic/cms/issues/14668) by @jasonvarga



## 6.18.1 (2026-05-11)

### What's fixed
- Tone down scheduled status badge in dark mode [#14641](https://github.com/statamic/cms/issues/14641) by @jasonvarga
- Fix date fieldtype input disappearing with underscore locales [#14643](https://github.com/statamic/cms/issues/14643) by @jasonvarga
- Harden remote URL validation [#14645](https://github.com/statamic/cms/issues/14645) by @jasonvarga



## 6.18.0 (2026-05-08)

### What's new
- Customizable crop ratios [#14630](https://github.com/statamic/cms/issues/14630) by @jackmcdade
- Add --preset option to `assets:generate-presets` [#14626](https://github.com/statamic/cms/issues/14626) by @ryanmitchell

### What's fixed
- Fix CP login bouncing after Inertia auto-follow [#14632](https://github.com/statamic/cms/issues/14632) by @jasonvarga
- Fix flaky TracksLastModified file timestamp test [#14634](https://github.com/statamic/cms/issues/14634) by @jasonvarga
- Hide redundant 'This field' timezone row in date pickers [#14635](https://github.com/statamic/cms/issues/14635) by @jasonvarga
- Simplify crop aspect ratio config formats [#14633](https://github.com/statamic/cms/issues/14633) by @jasonvarga



## 6.17.0 (2026-05-08)

### What's new
- Add configurable timezone for date fields in the Control Panel [#14554](https://github.com/statamic/cms/issues/14554) by @duncanmcclean
- Add `disabled` and `readOnly` props to `TimePicker` component [#14620](https://github.com/statamic/cms/issues/14620) by @duncanmcclean
- Add Timezones components [#14612](https://github.com/statamic/cms/issues/14612) by @jasonvarga
- Allow overriding date format preset options [#14600](https://github.com/statamic/cms/issues/14600) by @jasonvarga

### What's fixed
- Dirty state fixes [#14592](https://github.com/statamic/cms/issues/14592) by @jackmcdade
- Localize timezone tooltip in DatePicker [#14596](https://github.com/statamic/cms/issues/14596) by @jasonvarga
- Fix asset browser actions inside selector stack [#14565](https://github.com/statamic/cms/issues/14565) by @duncanmcclean
- Fix date-only formats shifting days due to timezone conversion [#14552](https://github.com/statamic/cms/issues/14552) by @duncanmcclean
- Avoid rendering time for dates in listings when appropriate [#14599](https://github.com/statamic/cms/issues/14599) by @jasonvarga
- Display timezone in DateRangePicker [#14601](https://github.com/statamic/cms/issues/14601) by @jasonvarga
- Fix date-only index fieldtype shifting across timezones [#14602](https://github.com/statamic/cms/issues/14602) by @jasonvarga
- Memoize preprocessed fields in Validator [#14605](https://github.com/statamic/cms/issues/14605) by @jasonvarga
- Show date fieldtype when searching for range [#14606](https://github.com/statamic/cms/issues/14606) by @jasonvarga
- Fix error when typing in a required date range field [#14607](https://github.com/statamic/cms/issues/14607) by @jasonvarga
- Fix HoverCard arrow not displaying [#14611](https://github.com/statamic/cms/issues/14611) by @jasonvarga
- Adjust translation method usage [#14610](https://github.com/statamic/cms/issues/14610) by @jasonvarga
- Fix stale asset listings across queued jobs [#14617](https://github.com/statamic/cms/issues/14617) by @ryanmitchell
- Fix replicator fields using wrong site context [#14616](https://github.com/statamic/cms/issues/14616) by @ryanmitchell
- Fix read-only/disabled states in `Radio` component [#14621](https://github.com/statamic/cms/issues/14621) by @duncanmcclean
- Lazy-load actions for collections, submissions & terms [#14097](https://github.com/statamic/cms/issues/14097) by @duncanmcclean
- Fix dated entries not syncing with origin revisions [#14216](https://github.com/statamic/cms/issues/14216) by @duncanmcclean
- Fix DateRangePicker crash when selecting first date in a range [#13512](https://github.com/statamic/cms/issues/13512) by @andrii-trush
- Fix moving custom section to 1st position in CP Nav [#12993](https://github.com/statamic/cms/issues/12993) by @duncanmcclean
- Fix read-only state in publish forms [#14623](https://github.com/statamic/cms/issues/14623) by @duncanmcclean
- Fix perPage limit in relationship stack listings [#14629](https://github.com/statamic/cms/issues/14629) by @wiktorm12
- Bump postcss from 8.5.9 to 8.5.13 [#14595](https://github.com/statamic/cms/issues/14595) by @dependabot
- Bump axios from 1.15.0 to 1.16.0 [#14613](https://github.com/statamic/cms/issues/14613) by @dependabot



## 6.16.0 (2026-05-01)

### What's new
- Add support for strict null coalescence (`???`) in Antlers parsing [#14545](https://github.com/statamic/cms/issues/14545) by @marcorieser
- Add hooks to asset listings [#14566](https://github.com/statamic/cms/issues/14566) by @edalzell
- Show license key status in about and support:details commands [#14574](https://github.com/statamic/cms/issues/14574) by @jasonvarga
- Support icon sets in names [#14579](https://github.com/statamic/cms/issues/14579) by @jasonvarga

### What's fixed
- Fix Comb search index delete() rewriting JSON when ref absent [#14550](https://github.com/statamic/cms/issues/14550) by @SUXUMI
- Include missing time chars in `DateFormat::containsTime` [#14555](https://github.com/statamic/cms/issues/14555) by @jasonvarga
- Update setup-cp-vite to install Vite 8 [#14559](https://github.com/statamic/cms/issues/14559) by @jasonvarga
- Fix cache invalidation when using custom fields in URI route [#14564](https://github.com/statamic/cms/issues/14564) by @duncanmcclean
- Fix validation bypass via spoofed Precognition-Validate-Only header [#14557](https://github.com/statamic/cms/issues/14557) by @duncanmcclean
- Restore selected site when resuming session [#14562](https://github.com/statamic/cms/issues/14562) by @duncanmcclean
- Fix relationship selector footer not sticking to bottom of stack [#14569](https://github.com/statamic/cms/issues/14569) by @duncanmcclean
- Fix asset selector drag-to-upload covering footer but not handling drops [#14551](https://github.com/statamic/cms/issues/14551) by @duncanmcclean
- Field margin balance [#14567](https://github.com/statamic/cms/issues/14567) by @jaygeorge
- Harden OrderBys [#14572](https://github.com/statamic/cms/issues/14572) by @jasonvarga
- Fix Asset field set to "Read-only" clipping filename [#14575](https://github.com/statamic/cms/issues/14575) by @jackmcdade
- Fix login redirects [#14560](https://github.com/statamic/cms/issues/14560) by @jasonvarga
- Design a better empty, read-only state for asset fields [#14578](https://github.com/statamic/cms/issues/14578) by @jackmcdade
- Avoid per-icon requests in the Icon storybook [#14580](https://github.com/statamic/cms/issues/14580) by @jasonvarga
- Fix updater crash when addon has no license [#14573](https://github.com/statamic/cms/issues/14573) by @duncanmcclean
- Lazy load Inertia page components [#14582](https://github.com/statamic/cms/issues/14582) by @jasonvarga
- Fix LivePreview listener leak and simplify Grid row updates [#14583](https://github.com/statamic/cms/issues/14583) by @jasonvarga
- Fix SavePipeline initial debounce delay [#14586](https://github.com/statamic/cms/issues/14586) by @jasonvarga
- Debounce LinkFieldtype URL writes [#14584](https://github.com/statamic/cms/issues/14584) by @jasonvarga
- Extract fieldtype update debounce to shared constant [#14587](https://github.com/statamic/cms/issues/14587) by @jasonvarga
- Wrap FieldAction instances with markRaw [#14589](https://github.com/statamic/cms/issues/14589) by @jasonvarga
- Color swatches get borders for contrast [#14591](https://github.com/statamic/cms/issues/14591) by @jackmcdade
- Deduplicate RelationshipInput in-flight item-data requests [#14590](https://github.com/statamic/cms/issues/14590) by @jasonvarga
- German translations [#14561](https://github.com/statamic/cms/issues/14561) by @helloDanuk
- French translations [#14585](https://github.com/statamic/cms/issues/14585) by @ebeauchamps



## 6.15.0 (2026-04-27)

### What's new
- Frontend Elevated Sessions [#14424](https://github.com/statamic/cms/issues/14424) by @duncanmcclean
- Frontend Two-Factor Authentication [#14525](https://github.com/statamic/cms/issues/14525) by @duncanmcclean
- Add config for disabling Elevated Sessions [#14464](https://github.com/statamic/cms/issues/14464) by @1stevengrant

### What's fixed
- Better Collaboration Avatars [#14511](https://github.com/statamic/cms/issues/14511) by @jackmcdade
- Fix addon settings blueprint cache collision with field settings blueprint [#14509](https://github.com/statamic/cms/issues/14509) by @duncanmcclean
- Show dashed border in assets fieldtype when field is read-only [#14507](https://github.com/statamic/cms/issues/14507) by @duncanmcclean
- Fix duplicate slugs allowed with depth-conditional routes [#14508](https://github.com/statamic/cms/issues/14508) by @duncanmcclean
- Combobox 2.0 [#13843](https://github.com/statamic/cms/issues/13843) by @duncanmcclean
- Persist active tab in URL hash on globals publish form [#14515](https://github.com/statamic/cms/issues/14515) by @duncanmcclean
- Always display time zone in DatePicker [#14518](https://github.com/statamic/cms/issues/14518) by @jasonvarga
- Fix blank page when visiting CP routes with invalid items [#14517](https://github.com/statamic/cms/issues/14517) by @jasonvarga
- Improve rate limiting [#14475](https://github.com/statamic/cms/issues/14475) by @ryanmitchell
- Hide default Statamic logo on frontend auth pages [#14522](https://github.com/statamic/cms/issues/14522) by @jasonvarga
- Update currencies dictionary [#14520](https://github.com/statamic/cms/issues/14520) by @tdrayson
- Allow extending asset preset generation command [#14521](https://github.com/statamic/cms/issues/14521) by @daun
- Fix NavBuilder crash when nav item has an unresolved children Closure [#14523](https://github.com/statamic/cms/issues/14523) by @v-Woody
- Fix Eloquent user merge setting roles and groups as model attributes [#14526](https://github.com/statamic/cms/issues/14526) by @duncanmcclean
- Fix `/!/nocache` and `/!/csrf` CSRF exemption on Laravel 13 [#14533](https://github.com/statamic/cms/issues/14533) by @ynamite
- Improve Link fieldtype in listings [#14535](https://github.com/statamic/cms/issues/14535) by @duncanmcclean
- Fix TypeError when asset last_modified meta is null [#14530](https://github.com/statamic/cms/issues/14530) by @v-Woody
- Fix Live Preview iframe becoming unscrollable after resizing in Chromium [#14542](https://github.com/statamic/cms/issues/14542) by @duncanmcclean
- Fix CP auth error when using multiple user providers [#14543](https://github.com/statamic/cms/issues/14543) by @andjsch
- Fix blank term edit screen and JS error for restricted users [#14537](https://github.com/statamic/cms/issues/14537) by @joshuablum
- Fix `durationForHumans` deprecation warning and rounding [#14541](https://github.com/statamic/cms/issues/14541) by @duncanmcclean
- Fix elevated session redirect for POST endpoints [#14544](https://github.com/statamic/cms/issues/14544) by @jasonvarga
- Always show success when using forgot password form [#14539](https://github.com/statamic/cms/issues/14539) by @jasonvarga
- Publish container tweaks [#14548](https://github.com/statamic/cms/issues/14548) by @jasonvarga
- Fix `updateChildPageUris` empty check never short-circuiting [#14547](https://github.com/statamic/cms/issues/14547) by @duncanmcclean
- French translations [#14514](https://github.com/statamic/cms/issues/14514) by @ebeauchamps



## 6.14.0 (2026-04-16)

### What's new
- Fieldset sections [#14297](https://github.com/statamic/cms/issues/14297) by @jackmcdade
- Collaboration support [#13974](https://github.com/statamic/cms/issues/13974) by @joshuablum

### What's fixed
- Use he-tree i18n prop for tree aria instructions [#14499](https://github.com/statamic/cms/issues/14499) by @jasonvarga
- Rename `Add Block` back to `Add Set` in replicators [#14503](https://github.com/statamic/cms/issues/14503) by @joshuablum
- Resolve Cascade content closure before checking content [#14502](https://github.com/statamic/cms/issues/14502) by @marcorieser
- Fix nocache database driver failing on MySQL with invalid UTF-8 [#14505](https://github.com/statamic/cms/issues/14505) by @jasonvarga
- Fix bard undos [#14506](https://github.com/statamic/cms/issues/14506) by @jackmcdade
- Fix collection listing search case insensitivity [#14486](https://github.com/statamic/cms/issues/14486) by @joshuablum
- Bump follow-redirects from 1.15.11 to 1.16.0 [#14498](https://github.com/statamic/cms/issues/14498) by @dependabot
- Bump dompurify from 3.3.3 to 3.4.0 [#14500](https://github.com/statamic/cms/issues/14500) by @dependabot



## 6.13.0 (2026-04-13)

### What's new
- Frontend Passkeys [#14453](https://github.com/statamic/cms/issues/14453) by @duncanmcclean
- Allow control over who can be impersonated in UserPolicy [#14469](https://github.com/statamic/cms/issues/14469) by @ryanmitchell

### What's fixed
- Fix Bard arrow keys/undo [#14467](https://github.com/statamic/cms/issues/14467) by @jackmcdade
- Fix visible he-tree accessibility text in tree view [#14465](https://github.com/statamic/cms/issues/14465) by @duncanmcclean
- Append to Bard Entry links [#11468](https://github.com/statamic/cms/issues/11468) by @edalzell
- Disable broadcast provider when broadcasting driver is null [#14471](https://github.com/statamic/cms/issues/14471) by @jasonvarga
- Make the collapsible section icon smaller to fit in with the rest of UI [#14478](https://github.com/statamic/cms/issues/14478) by @jaygeorge
- Add `.npmrc` file [#14477](https://github.com/statamic/cms/issues/14477) by @duncanmcclean
- Fix SVG sanitization tests [#14483](https://github.com/statamic/cms/issues/14483) by @duncanmcclean
- Use `cursor: pointer` when selecting from asset grid [#14487](https://github.com/statamic/cms/issues/14487) by @joshuablum
- Remove negative assertions from `TestCase` [#14458](https://github.com/statamic/cms/issues/14458) by @duncanmcclean
- Harden OrderBys [#14474](https://github.com/statamic/cms/issues/14474) by @duncanmcclean
- Harden query value resolution [#14476](https://github.com/statamic/cms/issues/14476) by @duncanmcclean
- French translations [#14479](https://github.com/statamic/cms/issues/14479) by @ebeauchamps
- Bump axios from 1.14.0 to 1.15.0 [#14473](https://github.com/statamic/cms/issues/14473) by @dependabot



## 6.12.0 (2026-04-08)

### What's new
- Add support for filtering conditions in Assets Tag [#13936](https://github.com/statamic/cms/issues/13936) by @jackmcdade

### What's fixed
- Add padding around 2FA QR code for dark mode scanning [#14460](https://github.com/statamic/cms/issues/14460) by @duncanmcclean
- Fix form submissions with non-UTF-8 data crashing the CP listing [#14461](https://github.com/statamic/cms/issues/14461) by @duncanmcclean
- Remove deprecated function calls [#14457](https://github.com/statamic/cms/issues/14457) by @justindantzer
- Upgrade to Vite 8 [#14459](https://github.com/statamic/cms/issues/14459) by @jasonvarga
- Nested fields should respect read-only state [#14351](https://github.com/statamic/cms/issues/14351) by @duncanmcclean



## 6.11.0 (2026-04-07)

### What's new
- Add support for public properties to PathDataManager [#11697](https://github.com/statamic/cms/issues/11697) by @marcorieser
- Add ability to filter submission exports [#14432](https://github.com/statamic/cms/issues/14432) by @jasonvarga
- Add elevated session guards to AssignGroups and AssignRoles actions [#14450](https://github.com/statamic/cms/issues/14450) by @jasonvarga

### What's fixed
- Fix Stache index re-entrancy causing null URIs on cold stache [#14181](https://github.com/statamic/cms/issues/14181) by @o1y
- Fix form submission types [#14430](https://github.com/statamic/cms/issues/14430) by @daun
- Support decimal values in Range fieldtype [#13096](https://github.com/statamic/cms/issues/13096) by @hastinbe
- Add `link` tag to allowed Antlers tags [#14438](https://github.com/statamic/cms/issues/14438) by @edalzell
- Add `@default` support to Antlers content allowlists [#14440](https://github.com/statamic/cms/issues/14440) by @jasonvarga
- Centralize SVG sanitization and sanitize CSS in style tags [#14442](https://github.com/statamic/cms/issues/14442) by @jasonvarga
- Fix serializable_classes issues [#14443](https://github.com/statamic/cms/issues/14443) by @jasonvarga
- Fix addon settings always showing as migratable [#14444](https://github.com/statamic/cms/issues/14444) by @duncanmcclean
- Fix creating passkeys with JSON session serialization [#14448](https://github.com/statamic/cms/issues/14448) by @duncanmcclean
- Stop auto-logging in users after password reset [#14454](https://github.com/statamic/cms/issues/14454) by @jasonvarga
- Fix sync/desync on localizable nested fields [#14335](https://github.com/statamic/cms/issues/14335) by @duncanmcclean
- French translations [#14431](https://github.com/statamic/cms/issues/14431) by @ebeauchamps
- Bump defu from 6.1.4 to 6.1.6 [#14434](https://github.com/statamic/cms/issues/14434) by @dependabot
- Bump vite from 7.1.12 to 7.3.2 [#14441](https://github.com/statamic/cms/issues/14441) by @dependabot



## 6.10.0 (2026-04-02)

### What's new
- Default values can be computed [#14279](https://github.com/statamic/cms/issues/14279) by @edalzell
- Ability to add to the filename replacements list [#14316](https://github.com/statamic/cms/issues/14316) by @edalzell

### What's fixed
- Harden OrderBys [#14421](https://github.com/statamic/cms/issues/14421) by @jasonvarga
- Serialize nocache regions before storing in cache [#14422](https://github.com/statamic/cms/issues/14422) by @jasonvarga
- Fix invalid HTML `lang` attribute [#14427](https://github.com/statamic/cms/issues/14427) by @duncanmcclean
- Add serializable classes to allowlist [#14416](https://github.com/statamic/cms/issues/14416) by @duncanmcclean
- Filter invalid UTF-8 locales from dictionary [#14426](https://github.com/statamic/cms/issues/14426) by @duncanmcclean
- Fallback to option key in listings when label is missing [#14429](https://github.com/statamic/cms/issues/14429) by @duncanmcclean
- Ensure moved/removed entries are statically invalidated [#14386](https://github.com/statamic/cms/issues/14386) by @ryanmitchell
- Catch axios errors in blueprint builder [#14428](https://github.com/statamic/cms/issues/14428) by @duncanmcclean
- Improve error handling when requiring starter kits [#14411](https://github.com/statamic/cms/issues/14411) by @duncanmcclean
- Ensure empty addon settings get default blueprint values [#14384](https://github.com/statamic/cms/issues/14384) by @ryanmitchell
- Bump lodash-es from 4.17.23 to 4.18.1 [#14425](https://github.com/statamic/cms/issues/14425) by @dependabot



## 6.9.0 (2026-04-01)

### What's new
- Add a Text component [#14247](https://github.com/statamic/cms/issues/14247) by @jaygeorge
- Emit `asset.saved` event from asset editor [#14392](https://github.com/statamic/cms/issues/14392) by @duncanmcclean

### What's fixed
- Fix collection whereStatus logic [#14380](https://github.com/statamic/cms/issues/14380) by @jackmcdade
- Implement whereStatus() on search query builder [#14387](https://github.com/statamic/cms/issues/14387) by @ryanmitchell
- Blueprint button order changes [#14365](https://github.com/statamic/cms/issues/14365) by @jaygeorge
- Fix address bar overlapping bottom of content (typically on iOS) [#14399](https://github.com/statamic/cms/issues/14399) by @jaygeorge
- Fix nested Bard toolbar focus issues [#14396](https://github.com/statamic/cms/issues/14396) by @jaygeorge
- Fix nav section border radius [#14409](https://github.com/statamic/cms/issues/14409) by @jaygeorge
- Fix conditional field borders [#14407](https://github.com/statamic/cms/issues/14407) by @thomasvantuycom
- Fix collection listing dates from wrapping [#14415](https://github.com/statamic/cms/issues/14415) by @jaygeorge
- Fix Parameters make method [#14418](https://github.com/statamic/cms/issues/14418) by @jasonvarga
- Prevent npm packages from executing malicious code via `postinstall` [#14417](https://github.com/statamic/cms/issues/14417) by @duncanmcclean
- French translations [#14393](https://github.com/statamic/cms/issues/14393) by @ebeauchamps
- Bump brace-expansion from 2.0.2 to 2.0.3 [#14383](https://github.com/statamic/cms/issues/14383) by @dependabot



## 6.8.0 (2026-03-27)

### What's new
- GraphQL API Authentication [#14292](https://github.com/statamic/cms/issues/14292) by @duncanmcclean
- Ability to disable two-factor authentication [#14263](https://github.com/statamic/cms/issues/14263) by @duncanmcclean
- Ability to select the date formatting locale [#14372](https://github.com/statamic/cms/issues/14372) by @jasonvarga
- Number formatter [#14373](https://github.com/statamic/cms/issues/14373) by @jasonvarga

### What's fixed
- Omit application name and URL from support:details [#14359](https://github.com/statamic/cms/issues/14359) by @jasonvarga
- Fix CP Nav active state when trailing slashes are enforced [#14363](https://github.com/statamic/cms/issues/14363) by @duncanmcclean
- Only change date for localizations with an explicit date set [#14362](https://github.com/statamic/cms/issues/14362) by @duncanmcclean
- Bring back responsive button groups [#13336](https://github.com/statamic/cms/issues/13336) by @daun
- Merge external class attrs through twMerge in UI components [#14379](https://github.com/statamic/cms/issues/14379) by @jasonvarga
- Reduce amount of data provided in Assets fieldtype meta [#14366](https://github.com/statamic/cms/issues/14366) by @duncanmcclean
- Filters can only be removed by clicking cross [#14220](https://github.com/statamic/cms/issues/14220) by @jaygeorge
- Bump reka-ui [#14368](https://github.com/statamic/cms/issues/14368) by @jasonvarga
- Bump picomatch from 2.3.1 to 2.3.2 [#14360](https://github.com/statamic/cms/issues/14360) by @dependabot



## 6.7.3 (2026-03-25)

### What's fixed
- Fix header z-index when creating a new nav [#14337](https://github.com/statamic/cms/issues/14337) by @jaygeorge
- Remove fixed height from SVGs in UI labels to prevent flickering [#14338](https://github.com/statamic/cms/issues/14338) by @jaygeorge
- Correct the Bard full-screen width [#14348](https://github.com/statamic/cms/issues/14348) by @jaygeorge
- Fix duplicate translation for "Edit Fieldset" [#14349](https://github.com/statamic/cms/issues/14349) by @duncanmcclean
- Delete unused `moment` translations [#14354](https://github.com/statamic/cms/issues/14354) by @duncanmcclean
- Revert "Fix translator locale" [#14358](https://github.com/statamic/cms/issues/14358) by @jasonvarga
- French translations [#14339](https://github.com/statamic/cms/issues/14339) by @ebeauchamps
- German translations [#14352](https://github.com/statamic/cms/issues/14352) by @helloDanuk



## 6.7.2 (2026-03-24)

### What's fixed
- DatePicker dates can't be strings [#14295](https://github.com/statamic/cms/issues/14295) by @edalzell
- Fix updated widget badge alignment [#14303](https://github.com/statamic/cms/issues/14303) by @jackmcdade
- Fix PHP sanitization edge cases [#14300](https://github.com/statamic/cms/issues/14300) by @duncanmcclean
- Fix Replicator Drag & Drop when multiple fields share the same handle [#14310](https://github.com/statamic/cms/issues/14310) by @duncanmcclean
- Fix live preview token scope [#14304](https://github.com/statamic/cms/issues/14304) by @jasonvarga
- Handle more cases in external url detection [#14315](https://github.com/statamic/cms/issues/14315) by @jasonvarga
- Allow external redirects from Form::getSubmissionRedirect [#14318](https://github.com/statamic/cms/issues/14318) by @jasonvarga
- Fix closure validation rules with Files fieldtype [#14319](https://github.com/statamic/cms/issues/14319) by @duncanmcclean
- Relationship fieldtype authorization tweaks [#14307](https://github.com/statamic/cms/issues/14307) by @duncanmcclean
- Add CSP header to svg route [#14325](https://github.com/statamic/cms/issues/14325) by @jasonvarga
- Add authorization to revision routes [#14301](https://github.com/statamic/cms/issues/14301) by @duncanmcclean
- Restrict markdown preview endpoint [#14326](https://github.com/statamic/cms/issues/14326) by @jasonvarga
- Sanitize password reset form redirect value [#14327](https://github.com/statamic/cms/issues/14327) by @jasonvarga
- Fix config through Antlers views [#14328](https://github.com/statamic/cms/issues/14328) by @jasonvarga
- Long dropdowns should be scrollable [#14333](https://github.com/statamic/cms/issues/14333) by @duncanmcclean
- Fix set picker position [#14332](https://github.com/statamic/cms/issues/14332) by @duncanmcclean
- Fix various timezone issues [#14322](https://github.com/statamic/cms/issues/14322) by @duncanmcclean
- Fix translator locale [#14323](https://github.com/statamic/cms/issues/14323) by @jasonvarga
- Fix 2FA setup modal not re-opening [#14309](https://github.com/statamic/cms/issues/14309) by @duncanmcclean
- Fix logo z-index in Outside.vue [#14299](https://github.com/statamic/cms/issues/14299) by @SteveEdson
- Fix `translator` error with Symfony Console 8 [#14330](https://github.com/statamic/cms/issues/14330) by @duncanmcclean
- Don't autofocus on non-root fields with "title" or "alt" name [#14329](https://github.com/statamic/cms/issues/14329) by @hivokas



## 6.7.1 (2026-03-18)

### What's fixed
- Hide "Duplicate Set" when max sets limit has been reached [#14275](https://github.com/statamic/cms/issues/14275) by @duncanmcclean
- Fix missing top border in read-only Assets fields [#14277](https://github.com/statamic/cms/issues/14277) by @duncanmcclean
- Hide set bodies when there are no fields [#14282](https://github.com/statamic/cms/issues/14282) by @jackmcdade
- Fieldset editing improvements [#14283](https://github.com/statamic/cms/issues/14283) by @jackmcdade
- Harden `URL::isExternalToApplication()` [#14287](https://github.com/statamic/cms/issues/14287) by @duncanmcclean
- Prevent opening set picker when `max_sets` limit has been reached [#14290](https://github.com/statamic/cms/issues/14290) by @duncanmcclean
- Harden password reset [#14294](https://github.com/statamic/cms/issues/14294) by @jasonvarga



## 6.7.0 (2026-03-17)

### What's new
- Add `Asset::moveUnique()` method [#14236](https://github.com/statamic/cms/issues/14236) by @lwekuiper

### What's fixed
- Sanitize SVGs on reupload [#14258](https://github.com/statamic/cms/issues/14258) by @duncanmcclean
- Fix error saving preferences when `theme` translations exist [#14266](https://github.com/statamic/cms/issues/14266) by @duncanmcclean
- Prevent logging git dependabot errors [#14257](https://github.com/statamic/cms/issues/14257) by @aerni
- Fix incorrect variable in return doc [#14265](https://github.com/statamic/cms/issues/14265) by @indykoning
- Fix error on `CreateForm` component in Storybook [#14264](https://github.com/statamic/cms/issues/14264) by @duncanmcclean
- Allow using SVGs from `vendor`/`node_modules` directories [#14261](https://github.com/statamic/cms/issues/14261) by @duncanmcclean
- Fix date formats [#14256](https://github.com/statamic/cms/issues/14256) by @jasonvarga
- Ensure images are refreshed properly after cropping [#14260](https://github.com/statamic/cms/issues/14260) by @duncanmcclean
- Handle validation rules on Files fieldtype [#14262](https://github.com/statamic/cms/issues/14262) by @duncanmcclean
- Make stacks smoother [#14210](https://github.com/statamic/cms/issues/14210) by @jaygeorge
- Fix TimePicker resetting to AM when typing [#14259](https://github.com/statamic/cms/issues/14259) by @duncanmcclean
- Rename to security [#14276](https://github.com/statamic/cms/issues/14276) by @jasonvarga
- Prevent path traversal in file dictionary [#14272](https://github.com/statamic/cms/issues/14272) by @duncanmcclean
- Prevent term creation via fieldtype without permission [#14274](https://github.com/statamic/cms/issues/14274) by @duncanmcclean



## 6.6.3 (2026-03-13)

### What's fixed
- Alphabetically order listing/publish container context lists & document `isDirty()` [#14245](https://github.com/statamic/cms/issues/14245) by @duncanmcclean
- Relationship endpoint authorization [#14254](https://github.com/statamic/cms/issues/14254) by @jasonvarga
- Replicator fieldtype endpoint hardening [#14255](https://github.com/statamic/cms/issues/14255) by @jasonvarga
- Show "Drop to Upload" on top when dragging file onto Asset field [#14250](https://github.com/statamic/cms/issues/14250) by @duncanmcclean
- Avoid globe cursor when dragging & dropping Bard sets [#14248](https://github.com/statamic/cms/issues/14248) by @duncanmcclean



## 6.6.2 (2026-03-12)

### What's fixed
- Fix color mode preference values [#14242](https://github.com/statamic/cms/issues/14242) by @jasonvarga
- Add `outside` class to outside layout [#14240](https://github.com/statamic/cms/issues/14240) by @duncanmcclean
- Only remove Bard set when backspace key is hit [#14189](https://github.com/statamic/cms/issues/14189) by @duncanmcclean
- Removed a comment from the js code output of the StaticCacher [#14233](https://github.com/statamic/cms/issues/14233) by @micahhenshaw
- French translations [#14243](https://github.com/statamic/cms/issues/14243) by @ebeauchamps



## 6.6.1 (2026-03-12)

### What's fixed
- Add "Content Search" string to translator's `$additionalStrings` array [#14226](https://github.com/statamic/cms/issues/14226) by @duncanmcclean
- Make image manipulation presets more readable [#14230](https://github.com/statamic/cms/issues/14230) by @jaygeorge
- Fix undefined variable in Bard fieldtype [#14238](https://github.com/statamic/cms/issues/14238) by @duncanmcclean
- French translations [#14232](https://github.com/statamic/cms/issues/14232) by @ebeauchamps
- Bump tar from 7.5.10 to 7.5.11 [#14231](https://github.com/statamic/cms/issues/14231) by @dependabot



## 6.6.0 (2026-03-11)

### What's new
- Image transparency checkerboard [#13975](https://github.com/statamic/cms/issues/13975) by @jaygeorge
- Support reference updates for custom fieldtypes and working copies [#13693](https://github.com/statamic/cms/issues/13693) by @morhi
- Asset listing filters [#14025](https://github.com/statamic/cms/issues/14025) by @daun
- Ability to save/reset changes to filter presets [#13956](https://github.com/statamic/cms/issues/13956) by @duncanmcclean

### What's fixed
- Improve tables in Bard fields, particularly dark mode [#14158](https://github.com/statamic/cms/issues/14158) by @jaygeorge
- Add `MiddleEllipsis` component to Storybook [#14215](https://github.com/statamic/cms/issues/14215) by @duncanmcclean
- Update ip_address protector to use request()->ips() [#14063](https://github.com/statamic/cms/issues/14063) by @gavynd6
- Fix $isNew detection after Asset::move() [#14140](https://github.com/statamic/cms/issues/14140) by @lwekuiper
- Avoid escaping dictionary fieldtype labels [#13845](https://github.com/statamic/cms/issues/13845) by @duncanmcclean
- Force full width on asset grid to account for smaller SVGs [#14164](https://github.com/statamic/cms/issues/14164) by @jaygeorge
- Avoid opening Command Palette when Bard field is focused & text is selected [#14019](https://github.com/statamic/cms/issues/14019) by @duncanmcclean
- Asset cropper fixes [#14173](https://github.com/statamic/cms/issues/14173) by @jaygeorge
- External URLs in the nav should render as anchor tags [#14174](https://github.com/statamic/cms/issues/14174) by @duncanmcclean
- Cancel inflight requests [#14178](https://github.com/statamic/cms/issues/14178) by @macaws
- Performance: Reduce duplicate cache reads on nav [#14179](https://github.com/statamic/cms/issues/14179) by @macaws
- Performance: memoize outpost [#14180](https://github.com/statamic/cms/issues/14180) by @macaws
- Memoize marketplace cache [#14182](https://github.com/statamic/cms/issues/14182) by @macaws
- Fix outline focus briefly showing as the stack comes in [#14187](https://github.com/statamic/cms/issues/14187) by @jaygeorge
- Use amber for update badges [#14175](https://github.com/statamic/cms/issues/14175) by @duncanmcclean
- Fix copy to clipboard input in light mode [#14186](https://github.com/statamic/cms/issues/14186) by @duncanmcclean
- Handle stop words case insensitive [#14201](https://github.com/statamic/cms/issues/14201) by @marcorieser
- Critical updates visibility [#14202](https://github.com/statamic/cms/issues/14202) by @jasonvarga
- Tiny border-radius fix from the checkerboard PR by @jaygeorge
- Collapse the assets fieldtype to its mobile layout at a higher breakpoint [#14212](https://github.com/statamic/cms/issues/14212) by @jaygeorge
- Fix expanding Bard sets in localized entries [#14214](https://github.com/statamic/cms/issues/14214) by @duncanmcclean
- Handle CarbonInterval instances in Localize middleware [#14209](https://github.com/statamic/cms/issues/14209) by @duncanmcclean
- Handle cancelled requests when generating slugs [#14211](https://github.com/statamic/cms/issues/14211) by @duncanmcclean
- Allow dev stability for local starter kit installations [#14208](https://github.com/statamic/cms/issues/14208) by @marcorieser
- Refresh CodeMirror instance when switching tabs [#14199](https://github.com/statamic/cms/issues/14199) by @duncanmcclean
- Update bulk action selections when individual row is deleted [#14196](https://github.com/statamic/cms/issues/14196) by @duncanmcclean
- Add skeleton ui to lazy loaded actions [#14217](https://github.com/statamic/cms/issues/14217) by @jaygeorge
- Various drag & drop fixes [#14219](https://github.com/statamic/cms/issues/14219) by @duncanmcclean
- Avoid sanitizing `target` attribute in `markdown()` helper [#14221](https://github.com/statamic/cms/issues/14221) by @duncanmcclean
- Fix create entry translations [#14223](https://github.com/statamic/cms/issues/14223) by @duncanmcclean
- Acquire stache-warming lock in Duplicates::find [#14176](https://github.com/statamic/cms/issues/14176) by @mmodler
- French translations [#14163](https://github.com/statamic/cms/issues/14163) by @dadaxr
- German translations [#14165](https://github.com/statamic/cms/issues/14165) by @helloDanuk
- French translations [#14166](https://github.com/statamic/cms/issues/14166) by @ebeauchamps
- Bump minimatch and dompurify [#14161](https://github.com/statamic/cms/issues/14161) by @jasonvarga
- Bump svgo from 3.3.2 to 3.3.3 [#14153](https://github.com/statamic/cms/issues/14153) by @dependabot
- Bump tar from 7.5.9 to 7.5.10 [#14156](https://github.com/statamic/cms/issues/14156) by @dependabot



## 6.5.0 (2026-03-04)

### What's new
- Add configuring callback functionality to statamic.js [#13811](https://github.com/statamic/cms/issues/13811) by @maurice-ellis
- Add `min`, `max`, `sum` and `avg` methods to Stache query builder [#13894](https://github.com/statamic/cms/issues/13894) by @duncanmcclean
- Laravel 13 [#13870](https://github.com/statamic/cms/issues/13870) by @duncanmcclean
- Image cropping [#13875](https://github.com/statamic/cms/issues/13875) by @jackmcdade
- Add option to show widget table headers [#14128](https://github.com/statamic/cms/issues/14128) by @jackmcdade
- Clean Asset Meta Command [#13934](https://github.com/statamic/cms/issues/13934) by @jackmcdade

### What's fixed
- Ignore toolbar shortcuts while inside menus [#14111](https://github.com/statamic/cms/issues/14111) by @daun
- Revert floating toolbar buttons inadvertently affected by 14036 [#14118](https://github.com/statamic/cms/issues/14118) by @jaygeorge
- When sets are expanded, add isolation to force a new stacking context [#14121](https://github.com/statamic/cms/issues/14121) by @jaygeorge
- Remove z-index from replicator [#14108](https://github.com/statamic/cms/issues/14108) by @jaygeorge
- Don't force an SVG aspect ratio in the asset preview thumbnails [#14107](https://github.com/statamic/cms/issues/14107) by @jaygeorge
- Fix replicator preview text merging during reorder [#14072](https://github.com/statamic/cms/issues/14072) by @dannyuk1982
- Show asset editor toolbar in more situations [#14127](https://github.com/statamic/cms/issues/14127) by @jasonvarga
- Fix query scopes in asset fieldtype [#14091](https://github.com/statamic/cms/issues/14091) by @duncanmcclean
- Minor adjustment to label margin [#14139](https://github.com/statamic/cms/issues/14139) by @jaygeorge
- Fix pjpg format being used as file extension in AssetUploader [#14134](https://github.com/statamic/cms/issues/14134) by @lwekuiper
- Updates section tweaks [#14129](https://github.com/statamic/cms/issues/14129) by @duncanmcclean
- Fix addon settings permissions [#14130](https://github.com/statamic/cms/issues/14130) by @duncanmcclean
- Apply existing container width breakpoints [#13910](https://github.com/statamic/cms/issues/13910) by @daun
- Prevent dropping nav item with children into root position [#13861](https://github.com/statamic/cms/issues/13861) by @duncanmcclean
- Antlers config backwards compatibility [#14146](https://github.com/statamic/cms/issues/14146) by @jasonvarga
- Config parsing exclusion [#14152](https://github.com/statamic/cms/issues/14152) by @jasonvarga
- Fix Antlers parser state restoration [#14151](https://github.com/statamic/cms/issues/14151) by @jasonvarga
- Remove pdf css [#14141](https://github.com/statamic/cms/issues/14141) by @jasonvarga
- More Antlers defaults [#14125](https://github.com/statamic/cms/issues/14125) by @jasonvarga
- Dutch translations [#14149](https://github.com/statamic/cms/issues/14149) by @JasperWelsing
- Dutch translations [#14143](https://github.com/statamic/cms/issues/14143) by @lwekuiper
- French translations [#14113](https://github.com/statamic/cms/issues/14113) by @dadaxr
- Bump storybook from 10.2.0 to 10.2.10 [#14112](https://github.com/statamic/cms/issues/14112) by @dependabot
- Bump rollup from 4.44.1 to 4.59.0 [#14106](https://github.com/statamic/cms/issues/14106) by @dependabot



## 6.4.1 (2026-02-27)

### What's fixed
- Revert caching of parsed items during Stache warming [#14104](https://github.com/statamic/cms/issues/14104) by @jasonvarga



## 6.4.0 (2026-02-27)

**This release contains a potentially breaking change for the sake of security.**

### What's new
- Floating toolbar keyboard shortcuts [#14036](https://github.com/statamic/cms/issues/14036) by @jaygeorge
- Add `disabled` prop to `Button` component [#14047](https://github.com/statamic/cms/issues/14047) by @duncanmcclean
- Provide extra values through container and publish form [#14041](https://github.com/statamic/cms/issues/14041) by @jasonvarga
- Make more colors themeable [#14013](https://github.com/statamic/cms/issues/14013) by @jaygeorge

### What's fixed
- Antlers hardening (**Breaking**: See PR for upgrade notes) [#14092](https://github.com/statamic/cms/issues/14092) by @jasonvarga
- Fix missing site name on Statamic Solo sites [#14038](https://github.com/statamic/cms/issues/14038) by @duncanmcclean
- Make red text values a consistent 600 [#14037](https://github.com/statamic/cms/issues/14037) by @jaygeorge
- Fix horizontal content card overflow [#14032](https://github.com/statamic/cms/issues/14032) by @daun
- Consistent Updates Widget Padding [#14030](https://github.com/statamic/cms/issues/14030) by @JohnathonKoster
- Cache parsed items during Stache warming [#14031](https://github.com/statamic/cms/issues/14031) by @o1y
- Avoid overflowing hint in relationship selector [#14033](https://github.com/statamic/cms/issues/14033) by @daun
- Remove invisible "link" space that could be accidentally clicked [#14040](https://github.com/statamic/cms/issues/14040) by @jaygeorge
- Widen google2fa constraint to support ^9.0 [#14027](https://github.com/statamic/cms/issues/14027) by @robbiekibler
- Removes trailing slash when building relative Site URLs [#14029](https://github.com/statamic/cms/issues/14029) by @JohnathonKoster
- Block methods in Antlers by default [#14042](https://github.com/statamic/cms/issues/14042) by @JohnathonKoster
- Mention extra provided values in `PublishContainer` docs [#14044](https://github.com/statamic/cms/issues/14044) by @duncanmcclean
- Fix Firefox not receiving text selection in nested Bards [#14021](https://github.com/statamic/cms/issues/14021) by @jaygeorge
- Fix empty dropdowns on collection show page [#14054](https://github.com/statamic/cms/issues/14054) by @duncanmcclean
- Clear progress bar when unmounting listing [#14046](https://github.com/statamic/cms/issues/14046) by @duncanmcclean
- Throw UnableToReadFile for invalid images in ImageGenerator [#14043](https://github.com/statamic/cms/issues/14043) by @mmodler
- Fix CSRF token on pages excluded from static caching [#14056](https://github.com/statamic/cms/issues/14056) by @duncanmcclean
- Improve PDF Viewer [#14064](https://github.com/statamic/cms/issues/14064) by @jasonvarga
- Antlers user content and config [#14065](https://github.com/statamic/cms/issues/14065) by @jasonvarga
- Sanitize SVGs in `Icon` component [#14075](https://github.com/statamic/cms/issues/14075) by @duncanmcclean
- Fix user name and email logic [#14079](https://github.com/statamic/cms/issues/14079) by @jasonvarga
- Fix elevated sessions [#14076](https://github.com/statamic/cms/issues/14076) by @jasonvarga
- Remove some unneeded z-indexes from the CodeMirror gutter [#14069](https://github.com/statamic/cms/issues/14069) by @jaygeorge
- Handle many tabs for both the blueprint and entry view [#14073](https://github.com/statamic/cms/issues/14073) by @jaygeorge
- Fit more filename characters into asset grid [#13979](https://github.com/statamic/cms/issues/13979) by @daun
- Fix user fieldtype search [#14084](https://github.com/statamic/cms/issues/14084) by @duncanmcclean
- Fix asset browser sorting [#14086](https://github.com/statamic/cms/issues/14086) by @duncanmcclean
- Harden auth redirects [#14093](https://github.com/statamic/cms/issues/14093) by @jasonvarga
- Harden redirects [#14099](https://github.com/statamic/cms/issues/14099) by @jasonvarga
- External Glide URL validation [#14101](https://github.com/statamic/cms/issues/14101) by @jasonvarga
- Clarify that `character_limit` option is only a recommendation [#14102](https://github.com/statamic/cms/issues/14102) by @duncanmcclean
- Fix error caused by empty globals [#14098](https://github.com/statamic/cms/issues/14098) by @duncanmcclean



## 6.3.3 (2026-02-20)

### What's fixed
- Fix `shouldUpdateUris` regex adding additional brackets to Antlers [#13995](https://github.com/statamic/cms/issues/13995) by @martyf
- Increase inline padding of badges [#14002](https://github.com/statamic/cms/issues/14002) by @jaygeorge
- Avoid stretching images to 100% height [#14003](https://github.com/statamic/cms/issues/14003) by @jaygeorge
- Adjust SVG dimensions [#14005](https://github.com/statamic/cms/issues/14005) by @jaygeorge
- Fix clipped floating bard toolbar in replicators [#14007](https://github.com/statamic/cms/issues/14007) by @jaygeorge
- Fix Starter Kit make:user command [#14000](https://github.com/statamic/cms/issues/14000) by @joshuablum
- Fix some field filters not being applied [#14015](https://github.com/statamic/cms/issues/14015) by @daun
- Fix external url logic [#14016](https://github.com/statamic/cms/issues/14016) by @jasonvarga
- Validate password reset url [#14023](https://github.com/statamic/cms/issues/14023) [#14008](https://github.com/statamic/cms/issues/14008) by @jasonvarga
- Harden html rendering [#14011](https://github.com/statamic/cms/issues/14011) by @jasonvarga
- Fix saving nested Bard fields [#14017](https://github.com/statamic/cms/issues/14017) by @duncanmcclean
- Fix hidden field filters when applying to all fields [#14020](https://github.com/statamic/cms/issues/14020) by @daun
- Avoid calling `->startOfDay()` on date range dates [#13865](https://github.com/statamic/cms/issues/13865) by @duncanmcclean
- French translations [#14004](https://github.com/statamic/cms/issues/14004) by @ebeauchamps



## 6.3.2 (2026-02-18)

### What's fixed
- Grid child fields should never use inline config style [#13964](https://github.com/statamic/cms/issues/13964) by @jackmcdade
- Remove deprecated errors [#13971](https://github.com/statamic/cms/issues/13971) by @martinoak
- Fix sidebar not showing after quick resize [#13969](https://github.com/statamic/cms/issues/13969) by @duncanmcclean
- Fix `emojis: false` not persisting on countries dictionary field [#13968](https://github.com/statamic/cms/issues/13968) by @duncanmcclean
- Fix Bard debounce race condition, Set move error, and Firefox scroll jumps [#13849](https://github.com/statamic/cms/issues/13849) by @o1y
- Fix new grid rows shared reference of previous row [#13955](https://github.com/statamic/cms/issues/13955) by @morhi
- Bard toolbar interactions [#13970](https://github.com/statamic/cms/issues/13970) by @JayGeorge
- Preload replicator meta/defaults when blueprint doesn't have a FQH [#13951](https://github.com/statamic/cms/issues/13951) by @duncanmcclean
- Prevent nested Bard Sets from being dropped outside their instance [#13851](https://github.com/statamic/cms/issues/13851) by @o1y
- Replicator Display Fixes [#13670](https://github.com/statamic/cms/issues/13670) by @JayGeorge
- Backdrop blur for modals [#13984](https://github.com/statamic/cms/issues/13984) by @JayGeorge
- Fix Spacer fieldtype collapse behaviour [#13985](https://github.com/statamic/cms/issues/13985) by @JayGeorge
- Fix folders not displaying in Bard link stack selector [#13986](https://github.com/statamic/cms/issues/13986) by @duncanmcclean
- Fix toasts from asset folder actions [#13988](https://github.com/statamic/cms/issues/13988) by @duncanmcclean
- Sanitize html in html fieldtype [#13990](https://github.com/statamic/cms/issues/13990) by @jasonvarga
- Don't use `motion-vue` for bard/replicator set animations [#13973](https://github.com/statamic/cms/issues/13973) by @duncanmcclean
- Prevent horizontal overflow on create form pages [#13866](https://github.com/statamic/cms/issues/13866) by @duncanmcclean
- Add always-on checkerboard for SVGs, and transparency button [#13982](https://github.com/statamic/cms/issues/13982) by @JayGeorge
- French translations [#13977](https://github.com/statamic/cms/issues/13977) by @ebeauchamps
- Bump tar from 7.5.7 to 7.5.9 [#13978](https://github.com/statamic/cms/issues/13978) by @dependabot



## 6.3.1 (2026-02-16)

### What's fixed
- Fix full width setting field widths [#13937](https://github.com/statamic/cms/issues/13937) by @jasonvarga
- Fix Bard grid set picker closing on reopen [#13941](https://github.com/statamic/cms/issues/13941) by @jackmcdade
- Fix table height changes on grid line hover in Bard [#13943](https://github.com/statamic/cms/issues/13943) by @jackmcdade
- Disambiguate toggles [#13942](https://github.com/statamic/cms/issues/13942) by @efc
- Tweak `modelValue` descriptions for DatePicker components [#13860](https://github.com/statamic/cms/issues/13860) by @duncanmcclean
- Fix dotted lines on Prefs screen [#13944](https://github.com/statamic/cms/issues/13944) by @jackmcdade
- Fix StackFooter dark mode [#13947](https://github.com/statamic/cms/issues/13947) by @jackmcdade
- Correct issues with Directive Node parsing [#13938](https://github.com/statamic/cms/issues/13938) by @JohnathonKoster
- Fix race condition in blueprint Apply & Save [#13950](https://github.com/statamic/cms/issues/13950) by @jackmcdade
- Fix asset Windows path issue [#13945](https://github.com/statamic/cms/issues/13945) by @jackmcdade
- Select display input when adding tabs/sections to blueprint [#13957](https://github.com/statamic/cms/issues/13957) by @duncanmcclean
- Fix issue with PHP tag and assignments [#13939](https://github.com/statamic/cms/issues/13939) by @JohnathonKoster
- Improve file upload handling when `max_files: 1` [#13962](https://github.com/statamic/cms/issues/13962) by @duncanmcclean
- Fix asset pagination when first page only contains folders [#13961](https://github.com/statamic/cms/issues/13961) by @duncanmcclean
- Prevent replicator restyle loop [#13963](https://github.com/statamic/cms/issues/13963) by @jasonvarga
- Fix `whereIn()`/`whereNotIn()` error for booleans [#13952](https://github.com/statamic/cms/issues/13952) by @duncanmcclean



## 6.3.0 (2026-02-14)

### What's new
- GraphQL introspection config [#13880](https://github.com/statamic/cms/issues/13880) by @TimHaerkens
- Add support link to header [#13889](https://github.com/statamic/cms/issues/13889) by @duncanmcclean
- Dotted settings [#13929](https://github.com/statamic/cms/issues/13929) by @edalzell
- Add inputs to edit focal points [#13935](https://github.com/statamic/cms/issues/13935) by @jackmcdade

### What's fixed
- Apply default pagination size in control panel listings [#13893](https://github.com/statamic/cms/issues/13893) by @daun
- Ensure sets in imported fields can be overridden [#13790](https://github.com/statamic/cms/issues/13790) by @duncanmcclean
- Sort form widget submissions by most recent first [#13890](https://github.com/statamic/cms/issues/13890) by @duncanmcclean
- Use separate hot file for Control Panel Vite [#13920](https://github.com/statamic/cms/issues/13920) by @duncanmcclean
- Fix error when closing stacks [#13926](https://github.com/statamic/cms/issues/13926) by @duncanmcclean
- Use tinted blacks for filled variants [#13919](https://github.com/statamic/cms/issues/13919) by @daun
- Fix error in relationship select field [#13925](https://github.com/statamic/cms/issues/13925) by @duncanmcclean
- Ensure cache store is empty AFTER files have been removed [#13907](https://github.com/statamic/cms/issues/13907) by @indykoning
- Improve Publish Container docs [#13912](https://github.com/statamic/cms/issues/13912) by @duncanmcclean
- Fix Command Palette recents not updating when navigating [#13908](https://github.com/statamic/cms/issues/13908) by @duncanmcclean
- Fix base css overriding addons [#13885](https://github.com/statamic/cms/issues/13885) by @jasonvarga
- Make `RunsUpdateScripts` trait usable in addon tests [#13898](https://github.com/statamic/cms/issues/13898) by @duncanmcclean
- Wire up allow fullscreen configs [#13932](https://github.com/statamic/cms/issues/13932) by @jasonvarga
- Prevent layout change when reordering grid rows [#13862](https://github.com/statamic/cms/issues/13862) by @duncanmcclean
- Stack config publish fields on mobile [#13847](https://github.com/statamic/cms/issues/13847) by @duncanmcclean
- Update docblock comment for `system.date_format` option [#13838](https://github.com/statamic/cms/issues/13838) by @duncanmcclean
- Focus input when creating/renaming filter views [#13848](https://github.com/statamic/cms/issues/13848) by @duncanmcclean
- Revert etags [#13933](https://github.com/statamic/cms/issues/13933) by @jasonvarga
- Improve Listing docs [#13867](https://github.com/statamic/cms/issues/13867) by @duncanmcclean
- Dutch translations [#13897](https://github.com/statamic/cms/issues/13897) by @Casb02
- French translations [#13903](https://github.com/statamic/cms/issues/13903) by @ebeauchamps
- Bump axios from 1.12.1 to 1.13.5 [#13899](https://github.com/statamic/cms/issues/13899) by @dependabot
- Bump markdown-it from 14.1.0 to 14.1.1 [#13930](https://github.com/statamic/cms/issues/13930) by @dependabot
- Bump qs from 6.14.1 to 6.14.2 [#13931](https://github.com/statamic/cms/issues/13931) by @dependabot



## 6.2.5 (2026-02-11)

### What's fixed
- Fix typo in static_caching.php [#13857](https://github.com/statamic/cms/issues/13857) by @duncanmcclean
- Update instructions for `Heading` component's `level` prop [#13868](https://github.com/statamic/cms/issues/13868) by @duncanmcclean
- Add docblocks for some store, stache and permission methods [#13877](https://github.com/statamic/cms/issues/13877) by @NeoIsRecursive
- Arguments should be ordered alphabetically in Storybook [#13871](https://github.com/statamic/cms/issues/13871) by @duncanmcclean
- Handle trailing slashes in CP Nav [#13846](https://github.com/statamic/cms/issues/13846) by @duncanmcclean
- Only trap stack's focus when its the top portal [#13858](https://github.com/statamic/cms/issues/13858) by @duncanmcclean
- Fix debugbar helper binding [#13873](https://github.com/statamic/cms/issues/13873) by @martyf
- Correct name of PayPal icon [#13891](https://github.com/statamic/cms/issues/13891) by @duncanmcclean
- Convert PHPUnit metadata to attributes [#13895](https://github.com/statamic/cms/issues/13895) by @duncanmcclean
- Fix after_save preference not persisting when default preferences override 'listing' [#13879](https://github.com/statamic/cms/issues/13879) by @el-schneider
- Asset auth fix [#13883](https://github.com/statamic/cms/issues/13883) by @duncanmcclean
- Account for custom fields when checking if entry URIs should be updated [#13859](https://github.com/statamic/cms/issues/13859) by @duncanmcclean
- German translations [#13864](https://github.com/statamic/cms/issues/13864) by @helloDanuk
- French translations [#13840](https://github.com/statamic/cms/issues/13840) by @ebeauchamps
- Dutch translations [#13841](https://github.com/statamic/cms/issues/13841) by @JasperWelsing



## 6.2.4 (2026-02-05)

### What's fixed
- Starter kit install with dev stability [#13824](https://github.com/statamic/cms/issues/13824) by @jasonvarga
- Replace uniqid with nanoid [#13833](https://github.com/statamic/cms/issues/13833) by @jasonvarga
- Switch from browser tests to storybook tests [#13313](https://github.com/statamic/cms/issues/13313) by @duncanmcclean
- Fix entry date shifting on save [#13837](https://github.com/statamic/cms/issues/13837) by @jasonvarga
- Fix entry publish permission [#13827](https://github.com/statamic/cms/issues/13827) by @PatrickJunod
- Russian translations [#13834](https://github.com/statamic/cms/issues/13834) by @dragomano



## 6.2.3 (2026-02-04)

### What's fixed
- Fix error when publishing webauthn migration [#13814](https://github.com/statamic/cms/issues/13814) by @duncanmcclean
- Localize time picker [#13820](https://github.com/statamic/cms/issues/13820) by @jasonvarga
- Store passkey last login in metadata [#13808](https://github.com/statamic/cms/issues/13808) by @jasonvarga
- Escape html in command palette [#13825](https://github.com/statamic/cms/issues/13825) by @jasonvarga



## 6.2.2 (2026-02-03)

### What's fixed
- Add auth to asset routes [#13810](https://github.com/statamic/cms/issues/13810) by @jasonvarga



## 6.2.1 (2026-02-03)

- Fix markdown fieldtype error when theres no container [#13809](https://github.com/statamic/cms/issues/13809) by @jasonvarga



## 6.2.0 (2026-02-03)

### What's new
- Show collection tree in navigation page selector [#13643](https://github.com/statamic/cms/issues/13643) by @duncanmcclean
- Max width control for the CP (Expand/Constrain Layout) [#13647](https://github.com/statamic/cms/issues/13647) by @JayGeorge
- Permissions Check/Uncheck All buttons [#13762](https://github.com/statamic/cms/issues/13762) by @jackmcdade
- Ctrl+k to open bard link stack [#13759](https://github.com/statamic/cms/issues/13759) by @jasonvarga
- Time field enhancements [#13799](https://github.com/statamic/cms/issues/13799) by @jasonvarga
- Copy to clipboard improvements and fixes throughout the CP [#13791](https://github.com/statamic/cms/issues/13791) by @joshuablum
- Support Laravel Debugbar 4 [#13781](https://github.com/statamic/cms/issues/13781) by @duncanmcclean

### What's fixed
- Fix asset selector padding [#13737](https://github.com/statamic/cms/issues/13737) by @duncanmcclean
- Fix adding sets stored in the legacy format [#13743](https://github.com/statamic/cms/issues/13743) by @duncanmcclean
- Nested bard fixed toolbars - remove sticky stacking approach [#13750](https://github.com/statamic/cms/issues/13750) by @JayGeorge
- Fix the z-index of the sticky markdown toolbar, plus position on mobile [#13751](https://github.com/statamic/cms/issues/13751) by @JayGeorge
- Improve focus on page load [#13357](https://github.com/statamic/cms/issues/13357) by @JayGeorge
- Only show site in search result badge when using multiple sites [#13752](https://github.com/statamic/cms/issues/13752) by @jasonvarga
- Fix asset index fieldtype slice length [#13757](https://github.com/statamic/cms/issues/13757) by @jasonvarga
- Fix TypeError with CarbonImmutable in Timezone Support [#13760](https://github.com/statamic/cms/issues/13760) by @ajnsn
- Hide the expand layout control when the content is small and it has no effect [#13761](https://github.com/statamic/cms/issues/13761) by @JayGeorge
- Hide "Collapsible" option for bard/replicator sets [#13763](https://github.com/statamic/cms/issues/13763) by @duncanmcclean
- Antlers Blade Components: Correct extra parenthesis in output [#13765](https://github.com/statamic/cms/issues/13765) by @JohnathonKoster
- Fix webauthn migration created by update script [#13769](https://github.com/statamic/cms/issues/13769) by @duncanmcclean
- Remove the inset style for relationship fields to make dark mode more consistent [#13784](https://github.com/statamic/cms/issues/13784) by @JayGeorge
- Fix Textarea component story missing an end tag [#13787](https://github.com/statamic/cms/issues/13787) by @joshuablum
- Fix Textarea component resize [#13788](https://github.com/statamic/cms/issues/13788) by @joshuablum
- Add missing tooltips import [#13783](https://github.com/statamic/cms/issues/13783) by @duncanmcclean
- Fix uploading assets via Markdown fieldtype [#13782](https://github.com/statamic/cms/issues/13782) by @duncanmcclean
- Avoid searching server results with fuzzysort [#13792](https://github.com/statamic/cms/issues/13792) by @duncanmcclean
- Clearing a required date field should set the date/time to now [#13794](https://github.com/statamic/cms/issues/13794) by @duncanmcclean
- Override z-index of DatePicker inside modals [#13802](https://github.com/statamic/cms/issues/13802) by @duncanmcclean
- Normalize collection listing mode preference [#13798](https://github.com/statamic/cms/issues/13798) by @jasonvarga
- Update `itemActions` state when switching localization [#13804](https://github.com/statamic/cms/issues/13804) by @duncanmcclean
- Avoid animation when loading Bard field with `collapse: true` [#13805](https://github.com/statamic/cms/issues/13805) by @duncanmcclean
- Disable Bard debouncing [#13797](https://github.com/statamic/cms/issues/13797) by @jasonvarga
- Fix login and passkeys [#13807](https://github.com/statamic/cms/issues/13807) by @jasonvarga
- French translations [#13738](https://github.com/statamic/cms/issues/13738) by @ebeauchamps



## 6.1.0 (2026-01-29)

### What's new
- Add duration column to asset browser [#13331](https://github.com/statamic/cms/issues/13331) by @daun
- Search instructions when searching sets [#13727](https://github.com/statamic/cms/issues/13727) by @duncanmcclean
- Add "mod+s" shortcut to save blueprint order [#13729](https://github.com/statamic/cms/issues/13729) by @heidkaemper
- Add "mod+s" shortcut to save collection order [#13724](https://github.com/statamic/cms/issues/13724) by @duncanmcclean

### What's fixed
- Improve the text fieldtype icon and the number icons [#13713](https://github.com/statamic/cms/issues/13713) by @JayGeorge
- Fix error when searching assets via the Command Palette [#13718](https://github.com/statamic/cms/issues/13718) by @duncanmcclean
- Fix "Icons" code example for buttons in Storybook [#13719](https://github.com/statamic/cms/issues/13719) by @duncanmcclean
- Bump tar from 7.5.6 to 7.5.7 [#13721](https://github.com/statamic/cms/issues/13721) by @dependabot
- Fix `Invalid ISO 8601 date time string` error from Date Fieldtype [#13701](https://github.com/statamic/cms/issues/13701) by Copilot
- Fix missing Live Preview componentUpdated function [#13733](https://github.com/statamic/cms/issues/13733) by @o1y
- After creating the assets folder, it keeps the last folder name [#13722](https://github.com/statamic/cms/issues/13722) by @nopticon
- Floating toolbar pointer improvements [#13712](https://github.com/statamic/cms/issues/13712) by @JayGeorge
- Fix adding sets to replicators nested inside Grid/Group fields [#13723](https://github.com/statamic/cms/issues/13723) by @duncanmcclean
- Use `ResolveValues` to resolve values in `EloquentQueryBuilder::pluck()` [#13726](https://github.com/statamic/cms/issues/13726) by @duncanmcclean



## 6.0.0 (2026-01-28)

### What's new
- Official 6.0 release! 🎉

### What's fixed
- Add a custom scrollbar for set pickers [#13686](https://github.com/statamic/cms/issues/13686) by @JayGeorge
- Prevent force mounting combobox to improve scroll performance [#13691](https://github.com/statamic/cms/issues/13691) by @jasonvarga
- Improve progress states [#13690](https://github.com/statamic/cms/issues/13690) by @JayGeorge
- Add pagination to package changelogs [#13692](https://github.com/statamic/cms/issues/13692) by @duncanmcclean
- Fix adding nested replicator sets [#13694](https://github.com/statamic/cms/issues/13694) by @duncanmcclean
- Prevent inline bard images from flickering when adding nodes [#13706](https://github.com/statamic/cms/issues/13706) by @duncanmcclean
- Remove the spinner from the loading bulk actions state [#13709](https://github.com/statamic/cms/issues/13709) by @JayGeorge
- Update type paths in package.json [#13700](https://github.com/statamic/cms/issues/13700) by @dadaxr
- Fix `$fakeStacheDirectory` path when running addon tests on Windows [#13710](https://github.com/statamic/cms/issues/13710) by @duncanmcclean
- Avoid Bard image alt input being focused on page load [#13705](https://github.com/statamic/cms/issues/13705) by @duncanmcclean
- Display error when `npm install` fails in `setup-cp-vite` command [#13702](https://github.com/statamic/cms/issues/13702) by @duncanmcclean
- Asset field listing preview improvements [#13708](https://github.com/statamic/cms/issues/13708) by @JayGeorge



## 6.0.0-beta.6 (2026-01-26)

### What's fixed
- Remove background blur from many places [#13663](https://github.com/statamic/cms/issues/13663) by @JayGeorge
- Make the stack hover effect a little less twitchy [#13662](https://github.com/statamic/cms/issues/13662) by @JayGeorge
- Delay bulk actions until ready [#13450](https://github.com/statamic/cms/issues/13450) by @JayGeorge
- Fix passkeys differently [#13666](https://github.com/statamic/cms/issues/13666) by @jasonvarga
- Remove negative assertions from `TestCase` [#13674](https://github.com/statamic/cms/issues/13674) by @duncanmcclean
- Update `orchestra/testbench` constraint in `make:addon` stub [#13675](https://github.com/statamic/cms/issues/13675) by @duncanmcclean
- Code gutter improvements [#13677](https://github.com/statamic/cms/issues/13677) by @JayGeorge
- Revision improvements [#13676](https://github.com/statamic/cms/issues/13676) by @JayGeorge
- Fix bard graphql test [#13678](https://github.com/statamic/cms/issues/13678) by @jasonvarga
- Move `resources/lang` directory to project root [#13679](https://github.com/statamic/cms/issues/13679) by @duncanmcclean
- Fix `default: now` on date fields [#13044](https://github.com/statamic/cms/issues/13044) by @duncanmcclean
- Reload actions after Publish/Unpublish in entry listing [#13672](https://github.com/statamic/cms/issues/13672) by @heidkaemper
- Fix adding Bard sets [#13669](https://github.com/statamic/cms/issues/13669) by @duncanmcclean
- Fix various console warnings [#13671](https://github.com/statamic/cms/issues/13671) by @duncanmcclean



## 6.0.0-beta.5 (2026-01-23)

### What's fixed
- Hide actions in entry fieldtype tree view [#13649](https://github.com/statamic/cms/issues/13649) by @duncanmcclean
- Command Palette: Display site in search result badge [#13650](https://github.com/statamic/cms/issues/13650) by @duncanmcclean
- Fix Bard Link Toolbar [#13306](https://github.com/statamic/cms/issues/13306) by @duncanmcclean
- French translations [#13653](https://github.com/statamic/cms/issues/13653) by @ebeauchamps
- Kill sibling transitions [#13658](https://github.com/statamic/cms/issues/13658) by @JayGeorge
- Restoring a revision should force a hard-reload of the page [#13656](https://github.com/statamic/cms/issues/13656) by @duncanmcclean
- Ensure replicator lines show after reaching `max_sets` limit [#13657](https://github.com/statamic/cms/issues/13657) by @duncanmcclean
- Improve Bard/Replicator performance during page load [#13427](https://github.com/statamic/cms/issues/13427) by @duncanmcclean
- Bard image button defaults [#13661](https://github.com/statamic/cms/issues/13661) by @jasonvarga
- Improve Combobox performance [#13625](https://github.com/statamic/cms/issues/13625) by @duncanmcclean
- Wrap `STATAMIC_REVISIONS_PATH` env value in `base_path()` [#13629](https://github.com/statamic/cms/issues/13629) by @duncanmcclean



## 6.0.0-beta.4 (2026-01-22)

### What's new
- Laravel Boost Guidelines [#13587](https://github.com/statamic/cms/issues/13587) by @duncanmcclean
- Alert component [#13599](https://github.com/statamic/cms/issues/13599) by @JayGeorge

### What's fixed
- Improve assets without filenames [#13584](https://github.com/statamic/cms/issues/13584) by @JayGeorge
- Fix `CodeEditor` previews in Storybook [#13588](https://github.com/statamic/cms/issues/13588) by @duncanmcclean
- Prevent linebreak for selected assets message [#13582](https://github.com/statamic/cms/issues/13582) by @JayGeorge
- German translations [#13581](https://github.com/statamic/cms/issues/13581) by @helloDanuk
- Opaque badges [#13586](https://github.com/statamic/cms/issues/13586) by @JayGeorge
- Run update scripts when updating to `6.0.0-beta.4` [#13594](https://github.com/statamic/cms/issues/13594) by @duncanmcclean
- Dynamic floating toolbar [#13597](https://github.com/statamic/cms/issues/13597) by @JayGeorge
- Prevent "Type / to insert a set" clashing with nodes [#13583](https://github.com/statamic/cms/issues/13583) by @duncanmcclean
- Fix missing preset tab container border under "New View" button [#13603](https://github.com/statamic/cms/issues/13603) by @jackmcdade
- Fix danger disabled button in dark mode [#13585](https://github.com/statamic/cms/issues/13585) by @JayGeorge
- Fix error when calculating stack depth for non-existent stack [#13606](https://github.com/statamic/cms/issues/13606) by @duncanmcclean
- Storybook - closer match Statamic branding [#13612](https://github.com/statamic/cms/issues/13612) by @JayGeorge
- Make `parent_uri` and other entry data available in static caching invalidation rules [#10233](https://github.com/statamic/cms/issues/10233) by @duncanmcclean
- Add `default` config option to Date fieldtype [#13546](https://github.com/statamic/cms/issues/13546) by @duncanmcclean
- Combobox Scrollbar tweaks [#13453](https://github.com/statamic/cms/issues/13453) by @duncanmcclean
- Fix incorrect index name passed to `InsertMultipleJob` job [#13617](https://github.com/statamic/cms/issues/13617) by @duncanmcclean
- Fixes UI inconsistencies [#13505](https://github.com/statamic/cms/issues/13505) by @kjetilhole
- Avoid generating slug for localization when field isn't localizable [#13549](https://github.com/statamic/cms/issues/13549) by @duncanmcclean
- Fix nested revealer fields [#12362](https://github.com/statamic/cms/issues/12362) by @duncanmcclean
- Run migration update scripts when updating to `6.0.0-beta.4` [#13631](https://github.com/statamic/cms/issues/13631) by @duncanmcclean
- Make PreventsSavingStacheItemsToDisk work with Pest PHP [#13640](https://github.com/statamic/cms/issues/13640) by @aerni
- Focus search input when opening relationship selector [#13642](https://github.com/statamic/cms/issues/13642) by @duncanmcclean
- Fix error when adding nested replicator set [#13630](https://github.com/statamic/cms/issues/13630) by @duncanmcclean
- npm audit fix [#13646](https://github.com/statamic/cms/issues/13646) by @jasonvarga
- Fix error when restoring revision [#13626](https://github.com/statamic/cms/issues/13626) by @duncanmcclean
- Avoid "Maximum recursive updates exceeded" error from tooltips [#13605](https://github.com/statamic/cms/issues/13605) by @duncanmcclean
- Hash URLs when saving nocache regions in database [#13152](https://github.com/statamic/cms/issues/13152) by @duncanmcclean
- Correct recursive form data merging [#13413](https://github.com/statamic/cms/issues/13413) by @mikemartin
- Group fieldtype gets padding only when border enabled [#13109](https://github.com/statamic/cms/issues/13109) by @martyf



## 6.0.0-beta.3 (2026-01-15)

### What's fixed
- Fix values being lost when reordering sets [#13545](https://github.com/statamic/cms/issues/13545) by @duncanmcclean
- French translations [#13544](https://github.com/statamic/cms/issues/13544) by @ebeauchamps
- Fix theme colors gray-950 and success [#13547](https://github.com/statamic/cms/issues/13547) by @heidkaemper
- Fix `level` prop example on Heading docs [#13553](https://github.com/statamic/cms/issues/13553) by @duncanmcclean
- Fix passkey error modal not closing [#13567](https://github.com/statamic/cms/issues/13567) by @duncanmcclean
- Improve Stricter WCAG 2.2 Mode [#13565](https://github.com/statamic/cms/issues/13565) by @JayGeorge
- Fix assets checkerboard border radius [#13568](https://github.com/statamic/cms/issues/13568) by @JayGeorge
- Escape command palette when navigating [#13569](https://github.com/statamic/cms/issues/13569) by @JayGeorge
- Menu icons [#13554](https://github.com/statamic/cms/issues/13554) by @JayGeorge
- Fix localizable toggle on fields [#13548](https://github.com/statamic/cms/issues/13548) by @duncanmcclean
- Avoid showing selected state on sets unless user has interacted with Bard [#13570](https://github.com/statamic/cms/issues/13570) by @duncanmcclean
- Fullscreen mode improvements for Bard and Markdown [#13495](https://github.com/statamic/cms/issues/13495) by @JayGeorge
- Date filter badges use local time [#13573](https://github.com/statamic/cms/issues/13573) by @jasonvarga
- Anchor nav marker position tweaks [#13575](https://github.com/statamic/cms/issues/13575) by @JayGeorge
- Fix `CreateForm` demos in Storybook [#13576](https://github.com/statamic/cms/issues/13576) by @duncanmcclean
- Stack fixes [#13555](https://github.com/statamic/cms/issues/13555) by @duncanmcclean
- Separate header logo and nav button [#13574](https://github.com/statamic/cms/issues/13574) by @JayGeorge
- Fix creating passkeys [#13566](https://github.com/statamic/cms/issues/13566) by @duncanmcclean
- Apply standard headers to field settings stacks [#13579](https://github.com/statamic/cms/issues/13579) by @jasonvarga
- Fix 2FA setup modal not opening [#13572](https://github.com/statamic/cms/issues/13572) by @duncanmcclean
- Run the CP through the W3C validator [#13550](https://github.com/statamic/cms/issues/13550) by @JayGeorge
- Fix open state of Disable 2FA modal [#13571](https://github.com/statamic/cms/issues/13571) by @duncanmcclean



## 6.0.0-beta.2 (2026-01-13)

### What's fixed
- Fix some focus clipping [#13465](https://github.com/statamic/cms/issues/13465) by @JayGeorge
- Avoid squashed Combobox options near viewport edge [#13489](https://github.com/statamic/cms/issues/13489) by @duncanmcclean
- Remove reka tabs outline [#13529](https://github.com/statamic/cms/issues/13529) by @JayGeorge
- Bring back logo version tooltip [#13528](https://github.com/statamic/cms/issues/13528) by @duncanmcclean
- Upgrade Storybook [#13534](https://github.com/statamic/cms/issues/13534) by @jasonvarga
- Fix tab dropdowns for presets [#13476](https://github.com/statamic/cms/issues/13476) by @JayGeorge
- Fix elevated session route [#13535](https://github.com/statamic/cms/issues/13535) by @jasonvarga
- Fix OAuth login links [#13540](https://github.com/statamic/cms/issues/13540) by @duncanmcclean
- Anchor positioned nav marker [#13536](https://github.com/statamic/cms/issues/13536) by @JayGeorge
- Only load video embed when field becomes visible [#13527](https://github.com/statamic/cms/issues/13527) by @duncanmcclean
- Grid dot menu improvements [#13500](https://github.com/statamic/cms/issues/13500) by @JayGeorge
- Make "Emails" field on configure forms page full-width [#13522](https://github.com/statamic/cms/issues/13522) by @duncanmcclean
- Panel: Show `header-actions` slot in the right of the header [#13524](https://github.com/statamic/cms/issues/13524) by @duncanmcclean
- Fix nested permissions in permission tree [#13523](https://github.com/statamic/cms/issues/13523) by @duncanmcclean
- Fix duplicate items in the Command Palette's "Recent" category [#13471](https://github.com/statamic/cms/issues/13471) by @duncanmcclean
- Fix bard full screen styles [#13490](https://github.com/statamic/cms/issues/13490) by @JayGeorge
- New folder ux improvements [#13515](https://github.com/statamic/cms/issues/13515) by @JayGeorge
- Remove custom Vue warnHandler [#13541](https://github.com/statamic/cms/issues/13541) by @jasonvarga



## 6.0.0-beta.1 (2026-01-12)

### What's fixed
- Fix uploading design in Files fieldtype [#13497](https://github.com/statamic/cms/issues/13497) by @duncanmcclean
- Ensure sidebar tab is only active when sidebar area is hidden [#13501](https://github.com/statamic/cms/issues/13501) by @duncanmcclean
- Markdown cheatsheet double close button [#13496](https://github.com/statamic/cms/issues/13496) by @JayGeorge
- Disable tabs when editing form blueprints [#13488](https://github.com/statamic/cms/issues/13488) by @duncanmcclean
- Don't redirect to referrer when 2FA challenge is required [#13491](https://github.com/statamic/cms/issues/13491) by @duncanmcclean
- Fix reorderable listings where items come from URL [#13487](https://github.com/statamic/cms/issues/13487) by @duncanmcclean
- Fix theme grid alignment [#13511](https://github.com/statamic/cms/issues/13511) by @JayGeorge
- Remove Bard's outer focus state when sets are selected [#13510](https://github.com/statamic/cms/issues/13510) by @JayGeorge
- Norwegian translations [#13504](https://github.com/statamic/cms/issues/13504) by @kjetilhole
- Fix markdown text color in dark mode [#13481](https://github.com/statamic/cms/issues/13481) by @kjetilhole
- Prevent `tabindex` prop type warnings on login page [#13493](https://github.com/statamic/cms/issues/13493) by @duncanmcclean
- Prevent the tree structure from flashing when disclosures open [#13462](https://github.com/statamic/cms/issues/13462) by @JayGeorge
- Asset tile and checkerboard improvements [#13502](https://github.com/statamic/cms/issues/13502) by @JayGeorge
- Adds "Set Alt" button in assets grid view [#13480](https://github.com/statamic/cms/issues/13480) by @kjetilhole
- Avoid making unnecessary requests in Relationship fieldtype [#13514](https://github.com/statamic/cms/issues/13514) by @duncanmcclean
- Add max files count [#13477](https://github.com/statamic/cms/issues/13477) by @JayGeorge
- Fix stacks closing immediately after opening [#13516](https://github.com/statamic/cms/issues/13516) by @duncanmcclean
- Pressing "esc" should blur CodeMirror inputs [#13474](https://github.com/statamic/cms/issues/13474) by @duncanmcclean



## 6.0.0-alpha.21 (2026-01-09)

### What's fixed
- Fix a few outdated asConfig field references [#13392](https://github.com/statamic/cms/issues/13392) by @jasonvarga
- Focus trap stacks [#13355](https://github.com/statamic/cms/issues/13355) by @JayGeorge
- Filter out invalid vue export keys [#13428](https://github.com/statamic/cms/issues/13428) by @jasonvarga
- Preference connectors [#13418](https://github.com/statamic/cms/issues/13418) by @JayGeorge
- Asset mode grid checkerboard fix [#13426](https://github.com/statamic/cms/issues/13426) by @JayGeorge
- Oauth icon fallbacks [#13422](https://github.com/statamic/cms/issues/13422) by @JayGeorge
- Mastodon icon should use `currentColor` [#13417](https://github.com/statamic/cms/issues/13417) by @duncanmcclean
- Hide add set bar at the top of Replicator fields when `max_sets` has been reached [#13420](https://github.com/statamic/cms/issues/13420) by @duncanmcclean
- Fix bard sets being a higher z index than the fixed bard toolbar [#13429](https://github.com/statamic/cms/issues/13429) by @JayGeorge
- Content overflows content card [#13415](https://github.com/statamic/cms/issues/13415) by @JayGeorge
- Prevent revealer fields from showing in replicator previews [#13419](https://github.com/statamic/cms/issues/13419) by @duncanmcclean
- French translations [#13397](https://github.com/statamic/cms/issues/13397) by @ebeauchamps
- German translations [#13406](https://github.com/statamic/cms/issues/13406) by @helloDanuk
- Add missing `chevron-up` icon [#13416](https://github.com/statamic/cms/issues/13416) by @duncanmcclean
- Fix Livewire CSRF token replacement [#13403](https://github.com/statamic/cms/issues/13403) by @aerni
- Tweak `SavePipeline` hooks [#13359](https://github.com/statamic/cms/issues/13359) by @duncanmcclean
- Fix stack focus trap height [#13423](https://github.com/statamic/cms/issues/13423) by @JayGeorge
- Ensure clicking option label actually opens the Combobox dropdown [#13454](https://github.com/statamic/cms/issues/13454) by @duncanmcclean
- Fix set picker not showing in fullscreen mode [#13460](https://github.com/statamic/cms/issues/13460) by @duncanmcclean
- Fix checkbox indeterminate state [#13446](https://github.com/statamic/cms/issues/13446) by @JayGeorge
- Prevent mastodon icon being cut off [#13447](https://github.com/statamic/cms/issues/13447) by @duncanmcclean
- Stacks updates [#13350](https://github.com/statamic/cms/issues/13350) by @duncanmcclean
- Stack background now uses content-bg from the theme [#13347](https://github.com/statamic/cms/issues/13347) by @JayGeorge
- Calendar: Fix `number-of-months` prop [#13455](https://github.com/statamic/cms/issues/13455) by @duncanmcclean
- Fix blueprint focus tabindex [#13458](https://github.com/statamic/cms/issues/13458) by @JayGeorge
- Fix Markdown buttons config field [#13456](https://github.com/statamic/cms/issues/13456) by @duncanmcclean
- Fix creating folders in empty asset container [#13440](https://github.com/statamic/cms/issues/13440) by @duncanmcclean
- Fix drag & dropping sets in Bard [#13438](https://github.com/statamic/cms/issues/13438) by @duncanmcclean
- Unset `image` key on sets unless preview image has been added [#13437](https://github.com/statamic/cms/issues/13437) by @duncanmcclean
- Theme text color corrections [#13468](https://github.com/statamic/cms/issues/13468) by @JayGeorge
- Uncomment Modal docs [#13467](https://github.com/statamic/cms/issues/13467) by @duncanmcclean
- Fix duplicating Bard sets [#13472](https://github.com/statamic/cms/issues/13472) by @duncanmcclean
- Asset modal with checkerboard pattern [#13469](https://github.com/statamic/cms/issues/13469) by @JayGeorge
- Table checkbox alignment [#13464](https://github.com/statamic/cms/issues/13464) by @JayGeorge
- Confirmation Modals [#13499](https://github.com/statamic/cms/issues/13499) by @jasonvarga
- Sort out temporary JS exports [#13475](https://github.com/statamic/cms/issues/13475) by @jasonvarga
- Checkerboard as the default [#13485](https://github.com/statamic/cms/issues/13485) by @JayGeorge



## 6.0.0-alpha.20 (2025-12-19)

### What's new
- Theme selector [#13293](https://github.com/statamic/cms/issues/13293) by @jasonvarga

### What's fixed
- Apply default preferences when logged out [#13363](https://github.com/statamic/cms/issues/13363) by @jasonvarga
- Pull bard floating toolbar above theads [#13380](https://github.com/statamic/cms/issues/13380) by @JayGeorge
- Fix space in entry publish form sidebar [#13381](https://github.com/statamic/cms/issues/13381) by @jasonvarga
- Fix link toolbar top radius [#13376](https://github.com/statamic/cms/issues/13376) by @JayGeorge
- Fix z index of reka poppers in stacks [#13375](https://github.com/statamic/cms/issues/13375) by @JayGeorge
- Use collection icon in widget [#13369](https://github.com/statamic/cms/issues/13369) by @duncanmcclean
- Automatically close date picker [#13377](https://github.com/statamic/cms/issues/13377) by @JayGeorge
- Remove side-by-side field setting [#13384](https://github.com/statamic/cms/issues/13384) by @jasonvarga
- Date time field borders [#13360](https://github.com/statamic/cms/issues/13360) by @JayGeorge
- Improve Storybook Docs [#13383](https://github.com/statamic/cms/issues/13383) by @duncanmcclean
- More obvious active subnav [#13386](https://github.com/statamic/cms/issues/13386) by @JayGeorge
- Use collection icon on empty state page [#13391](https://github.com/statamic/cms/issues/13391) by @duncanmcclean
- Fix alignment issue in `ContextHeader` component [#13390](https://github.com/statamic/cms/issues/13390) by @duncanmcclean
- Add `as` prop to `ContextItem` component [#13389](https://github.com/statamic/cms/issues/13389) by @duncanmcclean
- Fix architectural lines missing horizontal [#13387](https://github.com/statamic/cms/issues/13387) by @JayGeorge
- Fix conditional fields border [#13362](https://github.com/statamic/cms/issues/13362) by @JayGeorge
- Upload drag area improvements [#13361](https://github.com/statamic/cms/issues/13361) by @JayGeorge



## 6.0.0-alpha.19 (2025-12-16)

### What's new
- Warm paginated pages with `static:warm` command [#9493](https://github.com/statamic/cms/issues/9493) by @duncanmcclean

### What's fixed
- Fix focus trapping issue with `DatePicker` component [#13240](https://github.com/statamic/cms/issues/13240) by @duncanmcclean
- Improve grid fieldtype icon [#13242](https://github.com/statamic/cms/issues/13242) by @JayGeorge
- Optically align quick actions [#13236](https://github.com/statamic/cms/issues/13236) by @JayGeorge
- Fix listing slot issues [#13187](https://github.com/statamic/cms/issues/13187) by @duncanmcclean
- Improve group button shadows [#13237](https://github.com/statamic/cms/issues/13237) by @JayGeorge
- Improve header layout for mobile [#13239](https://github.com/statamic/cms/issues/13239) by @JayGeorge
- Remove keybindings when CreateForm component is unmounted [#13238](https://github.com/statamic/cms/issues/13238) by @duncanmcclean
- Improve the Fullscreen experiences for Bard, Replicator, Code, and Markdown. [#13243](https://github.com/statamic/cms/issues/13243) by @jackmcdade
- Listing button overflow masks now use the content-bg color [#13262](https://github.com/statamic/cms/issues/13262) by @jackmcdade
- Fix missing `fullscreen` config option for the fullscreen quick action in a replicator [#13245](https://github.com/statamic/cms/issues/13245) by @martyf
- Ensure theme color for progress bar is applied [#13256](https://github.com/statamic/cms/issues/13256) by @daun
- Import passkeys in `eloquent:import-users` command [#13259](https://github.com/statamic/cms/issues/13259) by @duncanmcclean
- Fix editing navigation without a tree [#13249](https://github.com/statamic/cms/issues/13249) by @duncanmcclean
- Only show relevant fieldtypes when editing form blueprint [#13248](https://github.com/statamic/cms/issues/13248) by @duncanmcclean
- Add disabled state for Field Actions to improve UX of expand/collapse buttons in Bard/Replicator fieldtypes [#13244](https://github.com/statamic/cms/issues/13244) by @martyf
- Fix scrolled bard toolbar z index [#13264](https://github.com/statamic/cms/issues/13264) by @JayGeorge
- Fix prop type warning from `replicator/Set.vue` [#13258](https://github.com/statamic/cms/issues/13258) by @duncanmcclean
- Add wildcard when passing class name to `addCpSearchable()` [#13247](https://github.com/statamic/cms/issues/13247) by @duncanmcclean
- Combobox: Prevent options being cut off & add scrollbar [#13211](https://github.com/statamic/cms/issues/13211) by @duncanmcclean
- Filter out `undefined` values for preview texts for sets [#13246](https://github.com/statamic/cms/issues/13246) by @martyf
- Nav tag: `is_parent` shouldn't be true when URL is `#` [#13263](https://github.com/statamic/cms/issues/13263) by @duncanmcclean
- Ability to invalidate specific URLs via Cache Manager utility [#13194](https://github.com/statamic/cms/issues/13194) by @duncanmcclean
- Prevent setting active tab from hash in inline publish forms [#13168](https://github.com/statamic/cms/issues/13168) by @duncanmcclean
- Fix round button examples to stories [#13272](https://github.com/statamic/cms/issues/13272) by @Jubeki
- Fix creating terms via terms fieldtype [#13277](https://github.com/statamic/cms/issues/13277) by @duncanmcclean
- Update usage of `:localized-fields` prop in terms publish form [#13278](https://github.com/statamic/cms/issues/13278) by @duncanmcclean
- German translation [#13279](https://github.com/statamic/cms/issues/13279) by @helloDanuk
- French translations [#13267](https://github.com/statamic/cms/issues/13267) by @ebeauchamps
- Modals should use the same portal as stacks [#13202](https://github.com/statamic/cms/issues/13202) by @duncanmcclean
- Publish dev build during `setup-cp-vite`/`make:fieldtype` commands [#13282](https://github.com/statamic/cms/issues/13282) by @duncanmcclean
- Fix modal mounting [#13284](https://github.com/statamic/cms/issues/13284) by @jasonvarga
- Fix status indicator on relationship items in listings [#13276](https://github.com/statamic/cms/issues/13276) by @duncanmcclean
- Merge extra form data recursively [#13271](https://github.com/statamic/cms/issues/13271) by @mikemartin
- Fix bard toolbar z index [#13285](https://github.com/statamic/cms/issues/13285) by @jackmcdade
- Customize columns border fixes [#13292](https://github.com/statamic/cms/issues/13292) by @JayGeorge
- Translate breadcrumb string [#13288](https://github.com/statamic/cms/issues/13288) by @duncanmcclean
- Use min-width on field condition dropdowns [#13289](https://github.com/statamic/cms/issues/13289) by @duncanmcclean
- Tweak fullscreen header actions behaviour to match field-level actions behaviour [#13286](https://github.com/statamic/cms/issues/13286) by @martyf
- Appearance, Theme, Color Mode naming [#13298](https://github.com/statamic/cms/issues/13298) by @jasonvarga
- Focusable quick actions [#13299](https://github.com/statamic/cms/issues/13299) by @jackmcdade
- Hide clear button on date filters [#13291](https://github.com/statamic/cms/issues/13291) by @duncanmcclean
- Dark mode fixes [#13317](https://github.com/statamic/cms/issues/13317) by @jackmcdade
- Fix Set Picker Modal [#13307](https://github.com/statamic/cms/issues/13307) by @duncanmcclean
- French translations [#13301](https://github.com/statamic/cms/issues/13301) by @ebeauchamps
- Bard full-screen tweaks [#13304](https://github.com/statamic/cms/issues/13304) by @JayGeorge
- Fix nav breakpoint being off by 1px [#13316](https://github.com/statamic/cms/issues/13316) by @JayGeorge
- Fix console error when icon is missing from nav item [#13319](https://github.com/statamic/cms/issues/13319) by @duncanmcclean
- Improve replicator click areas [#13173](https://github.com/statamic/cms/issues/13173) by @JayGeorge
- Remove global header z index [#13314](https://github.com/statamic/cms/issues/13314) by @JayGeorge
- Contextual sort icon [#13321](https://github.com/statamic/cms/issues/13321) by @JayGeorge
- Use min-width on field comparison operator dropdown [#13312](https://github.com/statamic/cms/issues/13312) by @helloDanuk
- Don't use sidebar slot in terms publish form unless its needed [#13325](https://github.com/statamic/cms/issues/13325) by @duncanmcclean
- Initialize translations before color mode [#13328](https://github.com/statamic/cms/issues/13328) by @duncanmcclean
- Fix collapsing sections with field conditions [#13326](https://github.com/statamic/cms/issues/13326) by @duncanmcclean
- Bring back type column in relationship selector [#13172](https://github.com/statamic/cms/issues/13172) by @duncanmcclean
- Fix nocache URL not being interpolated in static cache JavaScript [#13352](https://github.com/statamic/cms/issues/13352) by @el-schneider
- Collapse mobile nav when changing page [#13344](https://github.com/statamic/cms/issues/13344) by @JayGeorge
- Collapse nav on window shrink [#13348](https://github.com/statamic/cms/issues/13348) by @JayGeorge
- Scrolling horizontal lists [#13343](https://github.com/statamic/cms/issues/13343) by @JayGeorge
- Replicator focus state improvements [#13354](https://github.com/statamic/cms/issues/13354) by @JayGeorge
- Fix field conditions & validation rules not being persisted [#13353](https://github.com/statamic/cms/issues/13353) by @duncanmcclean
- Change table select decoration [#13345](https://github.com/statamic/cms/issues/13345) by @JayGeorge
- Improve disabled button legibility [#13337](https://github.com/statamic/cms/issues/13337) by @JayGeorge
- Code field theme system theme and semantics update [#13349](https://github.com/statamic/cms/issues/13349) by @JayGeorge
- Social login icon improvements [#13333](https://github.com/statamic/cms/issues/13333) by @JayGeorge
- Code fieldtype fixes [#13351](https://github.com/statamic/cms/issues/13351) by @JayGeorge
- Fix button group shadow extending beyond its buttons [#13332](https://github.com/statamic/cms/issues/13332) by @daun
- Ensure "cmd + s" bindings are destroyed when moving pages [#13283](https://github.com/statamic/cms/issues/13283) by @duncanmcclean
- Command palette improvements [#13356](https://github.com/statamic/cms/issues/13356) by @JayGeorge



## 6.0.0-alpha.18 (2025-12-03)

### What's new
- Support limit argument in explode modifier [#13089](https://github.com/statamic/cms/issues/13089) by @jacksleight
- Add Actions to Navigations and Global Sets [#13137](https://github.com/statamic/cms/issues/13137) by @o1y
- Storybook [#13116](https://github.com/statamic/cms/issues/13116) by @jasonvarga

### What's fixed
- Underline publish section instruction links [#13065](https://github.com/statamic/cms/issues/13065) by @daun
- Remove collapsed publish section contents from tab order [#13066](https://github.com/statamic/cms/issues/13066) by @daun
- Register `statamic.web` middleware group before booted callbacks [#13074](https://github.com/statamic/cms/issues/13074) by @jacksleight
- Define styles for large icon-only button variant [#13075](https://github.com/statamic/cms/issues/13075) by @daun
- French translations [#13073](https://github.com/statamic/cms/issues/13073) by @ebeauchamps
- German translations [#13070](https://github.com/statamic/cms/issues/13070) by @ebeauchamps
- Increase toggle area of collapsible publish sections [#13068](https://github.com/statamic/cms/issues/13068) by @daun
- Delete duplicate table border radius rule [#13077](https://github.com/statamic/cms/issues/13077) by @JayGeorge
- Asset fixes for the Grid fieldtype [#13058](https://github.com/statamic/cms/issues/13058) by @JayGeorge
- Bump description contrast up one level [#13090](https://github.com/statamic/cms/issues/13090) by @JayGeorge
- Date range improvements [#13088](https://github.com/statamic/cms/issues/13088) by @JayGeorge
- Text wrap balance error messages [#13087](https://github.com/statamic/cms/issues/13087) by @JayGeorge
- Fix Live Preview Pop out [#13083](https://github.com/statamic/cms/issues/13083) by @duncanmcclean
- Fix edit link to additional blueprints [#13086](https://github.com/statamic/cms/issues/13086) by @duncanmcclean
- Description contrast half way house [#13094](https://github.com/statamic/cms/issues/13094) by @JayGeorge
- Increase contrast between pressed and unpressed button variants [#13078](https://github.com/statamic/cms/issues/13078) by @daun
- Fix display of taxonomy preview targets [#13095](https://github.com/statamic/cms/issues/13095) by @duncanmcclean
- Fix missing "Create Folder" button in asset fieldtype selector [#13104](https://github.com/statamic/cms/issues/13104) by @duncanmcclean
- Sort global sets by title [#13103](https://github.com/statamic/cms/issues/13103) by @duncanmcclean
- Asset Replicator preview tweaks [#13107](https://github.com/statamic/cms/issues/13107) by @JayGeorge
- Drop support for Laravel 11 & PHP 8.2 [#13081](https://github.com/statamic/cms/issues/13081) by @duncanmcclean
- Smooth out dashboard widget transitions [#13106](https://github.com/statamic/cms/issues/13106) by @JayGeorge
- Narrow stack aesthetics [#13105](https://github.com/statamic/cms/issues/13105) by @JayGeorge
- Revert standalone UI package [#13118](https://github.com/statamic/cms/issues/13118) by @jasonvarga
- Vitest 4 [#13120](https://github.com/statamic/cms/issues/13120) by @jasonvarga
- JS Browser Tests [#13121](https://github.com/statamic/cms/issues/13121) by @jasonvarga
- Make the Structure fieldtype consistent with other relationship fieldtypes [#13119](https://github.com/statamic/cms/issues/13119) by @JayGeorge
- Fix dark switch border [#13127](https://github.com/statamic/cms/issues/13127) by @JayGeorge
- Make the Time fieldtype icons clearer [#13125](https://github.com/statamic/cms/issues/13125) by @JayGeorge
- tsconfig [#13130](https://github.com/statamic/cms/issues/13130) by @jasonvarga
- Various combobox fixes [#13053](https://github.com/statamic/cms/issues/13053) by @duncanmcclean
- Fix append prepend border in dark mode [#13129](https://github.com/statamic/cms/issues/13129) by @JayGeorge
- Fix separator on video fieldtype [#13128](https://github.com/statamic/cms/issues/13128) by @JayGeorge
- Improve dark mode heading icon color [#13115](https://github.com/statamic/cms/issues/13115) by @JayGeorge
- Vertically center combobox tags [#13132](https://github.com/statamic/cms/issues/13132) by @JayGeorge
- Prevent console warning about prop type in listing search [#13149](https://github.com/statamic/cms/issues/13149) by @duncanmcclean
- Prevent redirect when creating term via fieldtype [#13150](https://github.com/statamic/cms/issues/13150) by @duncanmcclean
- Starting & ending impersonation should trigger full page refreshes [#13148](https://github.com/statamic/cms/issues/13148) by @duncanmcclean
- Refactor how field settings are saved [#13147](https://github.com/statamic/cms/issues/13147) by @duncanmcclean
- Update replicator previews after reordering sets [#13113](https://github.com/statamic/cms/issues/13113) by @duncanmcclean
- Fix field dropdown in field conditions builder [#13143](https://github.com/statamic/cms/issues/13143) by @duncanmcclean
- Remove redundant `authorize` call when deleting a Blueprint [#13164](https://github.com/statamic/cms/issues/13164) by @martyf
- Bring back `$reveal` [#13156](https://github.com/statamic/cms/issues/13156) by @duncanmcclean
- Add file icon extensions [#13175](https://github.com/statamic/cms/issues/13175) by @daun
- Fix clear static cache string [#13193](https://github.com/statamic/cms/issues/13193) by @duncanmcclean
- Show sidebar when `actions` tab is provided [#13180](https://github.com/statamic/cms/issues/13180) by @duncanmcclean
- Only add "Browse the Marketplace" action to command palette for public addons [#13188](https://github.com/statamic/cms/issues/13188) by @duncanmcclean
- Avoid setting active nav item when click event is cancelled [#13185](https://github.com/statamic/cms/issues/13185) by @duncanmcclean
- Fix typo in svg icons [#13161](https://github.com/statamic/cms/issues/13161) by @mikemartin
- Show proper 404 pages instead of plain text [#13192](https://github.com/statamic/cms/issues/13192) by @duncanmcclean
- Fix "Create Entry" button on collection widget [#13082](https://github.com/statamic/cms/issues/13082) by @duncanmcclean
- Enforce 4 digit years [#13189](https://github.com/statamic/cms/issues/13189) by @duncanmcclean
- Improve Time Fieldtype UX [#13209](https://github.com/statamic/cms/issues/13209) by @duncanmcclean
- Allow custom widgets without min-height [#13179](https://github.com/statamic/cms/issues/13179) by @daun
- Remove background from main header icon [#13210](https://github.com/statamic/cms/issues/13210) by @daun
- Make dots consistent [#13203](https://github.com/statamic/cms/issues/13203) by @JayGeorge
- Ensure `savingRef` and `errorsRef` are returned as refs [#13208](https://github.com/statamic/cms/issues/13208) by @duncanmcclean
- Collection widget fixes [#13200](https://github.com/statamic/cms/issues/13200) by @JayGeorge
- Fix globals localization [#13191](https://github.com/statamic/cms/issues/13191) by @duncanmcclean
- Delete Blade `docs-callout` component [#13190](https://github.com/statamic/cms/issues/13190) by @duncanmcclean
- Export `architectural-background` for addons [#13182](https://github.com/statamic/cms/issues/13182) by @duncanmcclean
- Show media dimensions for all filetypes [#13218](https://github.com/statamic/cms/issues/13218) by @daun
- Add build verification step in test workflow [#13220](https://github.com/statamic/cms/issues/13220) by @jasonvarga
- Filter should focus on field after its been selected [#13181](https://github.com/statamic/cms/issues/13181) by @duncanmcclean
- Apply collection widget badge styling fixes to panel footer only [#13222](https://github.com/statamic/cms/issues/13222) by @jasonvarga
- Export Stack as a UI component [#13184](https://github.com/statamic/cms/issues/13184) by @duncanmcclean
- Add width and height columns to asset browser [#13219](https://github.com/statamic/cms/issues/13219) by @daun
- Bard: Avoid debouncing new or deleted nodes [#13167](https://github.com/statamic/cms/issues/13167) by @duncanmcclean
- Throw exception when trying to filter by `status` [#13153](https://github.com/statamic/cms/issues/13153) by @duncanmcclean
- Make array and table fieldtypes more similar [#13174](https://github.com/statamic/cms/issues/13174) by @JayGeorge
- Improve search indexing performance [#13126](https://github.com/statamic/cms/issues/13126) by @duncanmcclean
- Improve search indexing performance pt 2 [#13228](https://github.com/statamic/cms/issues/13228) by @jasonvarga
- Search Updates [#13108](https://github.com/statamic/cms/issues/13108) by @duncanmcclean
- Skip Laravel Herd test failure [#13229](https://github.com/statamic/cms/issues/13229) by @jasonvarga
- Cmd s to close a narrow section [#13100](https://github.com/statamic/cms/issues/13100) by @JayGeorge
- Add collapsible support to Group fieldtype [#13157](https://github.com/statamic/cms/issues/13157) by @martyf
- Fix vite dev for addons [#13241](https://github.com/statamic/cms/issues/13241) by @jasonvarga



## 6.0.0-alpha.17 (2025-11-14)

### What's new
- Add Alpine Precognition form driver [#12995](https://github.com/statamic/cms/issues/12995) by @jacksleight
- Prevent dumping when debug off [#13003](https://github.com/statamic/cms/issues/13003) by @ryanmitchell
- Add methods to Entry/Term Repos [#9815](https://github.com/statamic/cms/issues/9815) by @godismyjudge95
- Make the focus outline color themeable [#13048](https://github.com/statamic/cms/issues/13048) by @JayGeorge

### What's fixed
- Encapsulate button styles in the component itself for portability. [#12966](https://github.com/statamic/cms/issues/12966) by @jackmcdade
- Fix create folder color [#12994](https://github.com/statamic/cms/issues/12994) by @JayGeorge
- Increase combobox text size [#12991](https://github.com/statamic/cms/issues/12991) by @JayGeorge
- Fix live preview device select [#12987](https://github.com/statamic/cms/issues/12987) by @JayGeorge
- Remove nav sidebar shadow when closed [#12983](https://github.com/statamic/cms/issues/12983) by @JayGeorge
- Update pull request template for v6 [#12981](https://github.com/statamic/cms/issues/12981) by @duncanmcclean
- Ensure custom icons with fixed width/height are sized correctly [#12985](https://github.com/statamic/cms/issues/12985) by @duncanmcclean
- Various revision fixes [#12996](https://github.com/statamic/cms/issues/12996) by @duncanmcclean
- Add "Done" button to listing filters stack [#12976](https://github.com/statamic/cms/issues/12976) by @duncanmcclean
- French translations [#12989](https://github.com/statamic/cms/issues/12989) by @ebeauchamps
- Use correct first day of the week in week view [#12988](https://github.com/statamic/cms/issues/12988) by @duncanmcclean
- Tweak text in remove page confirmation modal [#12998](https://github.com/statamic/cms/issues/12998) by @duncanmcclean
- Fix bg architectural lines for dark mode [#12977](https://github.com/statamic/cms/issues/12977) by @JayGeorge
- Add hook for asset warm presets [#12971](https://github.com/statamic/cms/issues/12971) by @godismyjudge95
- Recalculate stack offset when the window is resized [#12999](https://github.com/statamic/cms/issues/12999) by @duncanmcclean
- Fix Bard's floating toolbar in fullscreen mode [#12990](https://github.com/statamic/cms/issues/12990) by @duncanmcclean
- Hide "Your Session is Expiring" modal when 2FA modal is open [#12997](https://github.com/statamic/cms/issues/12997) by @duncanmcclean
- Fix error when creating nav items [#13000](https://github.com/statamic/cms/issues/13000) by @duncanmcclean
- Ensure `hiddenFields` state is correct [#12980](https://github.com/statamic/cms/issues/12980) by @duncanmcclean
- Avoid refreshing Codemirror [#13001](https://github.com/statamic/cms/issues/13001) by @duncanmcclean
- Wrap widget header in a slot [#12973](https://github.com/statamic/cms/issues/12973) by @daun
- Live preview improvements [#12984](https://github.com/statamic/cms/issues/12984) by @JayGeorge
- Prevent divide y borders where child is hidden [#13005](https://github.com/statamic/cms/issues/13005) by @JayGeorge
- Fix permission label translations [#12992](https://github.com/statamic/cms/issues/12992) by @duncanmcclean
- Use correct mathematical symbol for display of dimensions [#13009](https://github.com/statamic/cms/issues/13009) by @daun
- Array fieldtype table fixes [#13011](https://github.com/statamic/cms/issues/13011) by @JayGeorge
- Adjust asset preview border radius [#13010](https://github.com/statamic/cms/issues/13010) by @daun
- Display asset modification date in tooltip [#13012](https://github.com/statamic/cms/issues/13012) by @daun
- Ability to have a custom Entry class per collection [#11203](https://github.com/statamic/cms/issues/11203) by @edalzell
- Fix `Invalid Date` error on required date fields [#12798](https://github.com/statamic/cms/issues/12798) by @duncanmcclean
- Bard focus ring adjustment [#13015](https://github.com/statamic/cms/issues/13015) by @JayGeorge
- Fix color fieldtype popover position [#13017](https://github.com/statamic/cms/issues/13017) by @JayGeorge
- Remove double shadow from toggle items [#13016](https://github.com/statamic/cms/issues/13016) by @JayGeorge
- Fix missing translation for user group blueprint [#12649](https://github.com/statamic/cms/issues/12649) by @duncanmcclean
- Tweak blueprint section placeholder text [#13020](https://github.com/statamic/cms/issues/13020) by @duncanmcclean
- Avoid duplicate dirty state warnings [#13018](https://github.com/statamic/cms/issues/13018) by @duncanmcclean
- Left align date fieldtype popover [#13019](https://github.com/statamic/cms/issues/13019) by @JayGeorge
- Bring sizes of custom logo and avatar closer together [#13021](https://github.com/statamic/cms/issues/13021) by @daun
- Support text-only custom logos [#13023](https://github.com/statamic/cms/issues/13023) by @daun
- Publish container text direction [#13024](https://github.com/statamic/cms/issues/13024) by @jasonvarga
- Adjust 950 color value for other hues [#13030](https://github.com/statamic/cms/issues/13030) by @JayGeorge
- Indent color vars nicerer [#13026](https://github.com/statamic/cms/issues/13026) by @JayGeorge
- Dark mode fix assets text contrast [#13025](https://github.com/statamic/cms/issues/13025) by @JayGeorge
- Tweak calendar fieldtype [#13034](https://github.com/statamic/cms/issues/13034) by @JayGeorge
- Bump lowest composer constraints [#13038](https://github.com/statamic/cms/issues/13038) by @jasonvarga
- Improve blueprint breadcrumbs [#13045](https://github.com/statamic/cms/issues/13045) by @duncanmcclean
- Address near-identical translation strings [#13028](https://github.com/statamic/cms/issues/13028) by @duncanmcclean
- Trigger full-page refresh after saving sites [#13032](https://github.com/statamic/cms/issues/13032) by @duncanmcclean
- Show Statamic's 404 page when nav doesn't exist [#13041](https://github.com/statamic/cms/issues/13041) by @duncanmcclean
- Various navigation fixes [#13039](https://github.com/statamic/cms/issues/13039) by @duncanmcclean
- Add `config:app:locale` option to sites locale dropdown [#13033](https://github.com/statamic/cms/issues/13033) by @duncanmcclean
- Fix double page tree panel in selector [#13046](https://github.com/statamic/cms/issues/13046) by @jasonvarga
- Refactor CSS color variables [#13008](https://github.com/statamic/cms/issues/13008) by @andjsch
- Focus the "Display" input when opening section edit stack [#13061](https://github.com/statamic/cms/issues/13061) by @duncanmcclean
- Add max widths to pages [#13062](https://github.com/statamic/cms/issues/13062) by @duncanmcclean
- Clear command palette actions when navigating between pages [#13059](https://github.com/statamic/cms/issues/13059) by @duncanmcclean
- Move blueprint tab edit fields into a stack [#13050](https://github.com/statamic/cms/issues/13050) by @duncanmcclean
- Add layout actions to Command Palette on collection show page [#13057](https://github.com/statamic/cms/issues/13057) by @duncanmcclean
- Remove unnecessary padding from Dictionary Fields fieldtype [#13060](https://github.com/statamic/cms/issues/13060) by @duncanmcclean
- Add IDs to create form fields [#13055](https://github.com/statamic/cms/issues/13055) by @duncanmcclean
- Add `gray-150` to replace `bg-gray-200/55` [#13040](https://github.com/statamic/cms/issues/13040) by @JayGeorge
- Prevent opening nav item in new tab from updating active state [#13056](https://github.com/statamic/cms/issues/13056) by @duncanmcclean
- Apply correct icon classes to appended input icons [#13051](https://github.com/statamic/cms/issues/13051) by @daun
- Make listing search input clearable via button [#13052](https://github.com/statamic/cms/issues/13052) by @daun



## 6.0.0-alpha.16 (2025-11-06)

### What's new
- Enable background re-caching of static cache [#9396](https://github.com/statamic/cms/issues/9396) by @ryanmitchell
- Template Scaffolding Improvements [#12872](https://github.com/statamic/cms/issues/12872) by @JohnathonKoster
- Add login passkey autocomplete [#12880](https://github.com/statamic/cms/issues/12880) by @ryanmitchell
- Support fieldsets in subdirectories [#9341](https://github.com/statamic/cms/issues/9341) by @duncanmcclean
- Revision Query builder [#10437](https://github.com/statamic/cms/issues/10437) by @ryanmitchell
- Add `min`, `max`, and `step` attributes to Integer and Float fieldtypes [#12395](https://github.com/statamic/cms/issues/12395) by @ELowry
- Generate Vue components from `make:widget`  [#12886](https://github.com/statamic/cms/issues/12886) by @duncanmcclean

### What's fixed
- Avoid rendering `DynamicHtmlRenderer` for Vue widgets [#12871](https://github.com/statamic/cms/issues/12871) by @duncanmcclean
- Add a period to avoid a new translation string [#12881](https://github.com/statamic/cms/issues/12881) by @ryanmitchell
- Indigo 700 is now the default primary/accent color [#12887](https://github.com/statamic/cms/issues/12887) by @jackmcdade
- Right-align toggles in config publish forms [#12889](https://github.com/statamic/cms/issues/12889) by @duncanmcclean
- Use a modal instead of a prompt for create passkey [#12879](https://github.com/statamic/cms/issues/12879) by @ryanmitchell
- Only send input attributes to the input [#12892](https://github.com/statamic/cms/issues/12892) by @jasonvarga
- French translations [#12883](https://github.com/statamic/cms/issues/12883) by @ebeauchamps
- Fix types in `Settings` interface [#12867](https://github.com/statamic/cms/issues/12867) by @JayGeorge
- Delete background aa [#12900](https://github.com/statamic/cms/issues/12900) by @JayGeorge
- Revert right-aligning toggles [#12902](https://github.com/statamic/cms/issues/12902) by @duncanmcclean
- Add dark mode variant to addon `tailwind.css` [#12901](https://github.com/statamic/cms/issues/12901) by @duncanmcclean
- Update Algolia [#12903](https://github.com/statamic/cms/issues/12903) by @jasonvarga
- 2fa design tweaks [#12899](https://github.com/statamic/cms/issues/12899) by @JayGeorge
- Make blue the accent UI color [#12906](https://github.com/statamic/cms/issues/12906) by @JayGeorge
- Make prop example consistent between Vue & Blade widget stubs  [#12912](https://github.com/statamic/cms/issues/12912) by @duncanmcclean
- Passkey aa gray fix [#12904](https://github.com/statamic/cms/issues/12904) by @JayGeorge
- Pull publish tabs up [#12911](https://github.com/statamic/cms/issues/12911) by @JayGeorge
- More nuanced light and dark vars [#12917](https://github.com/statamic/cms/issues/12917) by @JayGeorge
- npm audit fix [#12920](https://github.com/statamic/cms/issues/12920) by @jasonvarga
- Fix `container` config option on asset folder fieldtype [#12919](https://github.com/statamic/cms/issues/12919) by @duncanmcclean
- Only apply config layout to top-level fields [#12882](https://github.com/statamic/cms/issues/12882) by @duncanmcclean
- Fake process in tests [#12922](https://github.com/statamic/cms/issues/12922) by @jasonvarga
- German translations [#12921](https://github.com/statamic/cms/issues/12921) by @helloDanuk
- Remove `validate` key from publish array [#12918](https://github.com/statamic/cms/issues/12918) by @duncanmcclean
- Make the focus style more consistent [#12916](https://github.com/statamic/cms/issues/12916) by @JayGeorge
- Filters close button position fix [#12924](https://github.com/statamic/cms/issues/12924) by @JayGeorge
- Ignore test changes in Vite [#12928](https://github.com/statamic/cms/issues/12928) by @jasonvarga
- Add singular translation for entry count on collection grid [#12931](https://github.com/statamic/cms/issues/12931) by @duncanmcclean
- Optically size fieldtype icons [#12936](https://github.com/statamic/cms/issues/12936) by @JayGeorge
- Address input regressions [#12940](https://github.com/statamic/cms/issues/12940) by @jasonvarga
- Add a `creating-entry` hook to allow default values to be set [#8643](https://github.com/statamic/cms/issues/8643) by @ryanmitchell
- Fix re-used state in publish forms [#12937](https://github.com/statamic/cms/issues/12937) by @duncanmcclean
- Publish migration for `webauthn` table during upgrade process [#12938](https://github.com/statamic/cms/issues/12938) by @duncanmcclean
- Remove `header` widget [#12946](https://github.com/statamic/cms/issues/12946) by @duncanmcclean
- Prevent publish form jumping to top as sidebar shows/hides [#12948](https://github.com/statamic/cms/issues/12948) by @duncanmcclean
- Prevent addon settings blueprints from being edited  [#12866](https://github.com/statamic/cms/issues/12866) by @duncanmcclean
- Prevent fieldtype components mounting twice  [#12950](https://github.com/statamic/cms/issues/12950) by @duncanmcclean
- Inertia-ify more things [#12942](https://github.com/statamic/cms/issues/12942) by @duncanmcclean
- Revision history improvements [#12949](https://github.com/statamic/cms/issues/12949) by @JayGeorge
- Tidy up stack headers [#12941](https://github.com/statamic/cms/issues/12941) by @JayGeorge
- Revision history tweaks [#12955](https://github.com/statamic/cms/issues/12955) by @JayGeorge
- Blue text fix [#12956](https://github.com/statamic/cms/issues/12956) by @JayGeorge
- Add missing `arrow-up` icon [#12954](https://github.com/statamic/cms/issues/12954) by @duncanmcclean
- Fix error on navigation edit page [#12952](https://github.com/statamic/cms/issues/12952) by @duncanmcclean
- Delete Tooltip UI component in favour of `v-tooltip` [#12953](https://github.com/statamic/cms/issues/12953) by @duncanmcclean
- Link Fieldtype API changes [#11375](https://github.com/statamic/cms/issues/11375) by @duncanmcclean
- Fix pro badge tooltip [#12958](https://github.com/statamic/cms/issues/12958) by @duncanmcclean
- Fix avatar squishing [#12957](https://github.com/statamic/cms/issues/12957) by @JayGeorge
- Fix page tree links [#12968](https://github.com/statamic/cms/issues/12968) by @duncanmcclean
- Fix locale select text contrast [#12964](https://github.com/statamic/cms/issues/12964) by @JayGeorge
- Adjust empty state empty screens on mobile [#12965](https://github.com/statamic/cms/issues/12965) by @JayGeorge
- Add alternative keyboard shortcut for toggling the nav [#12967](https://github.com/statamic/cms/issues/12967) by @duncanmcclean
- Various Bard fixes [#12963](https://github.com/statamic/cms/issues/12963) by @duncanmcclean
- Fix the Markdown fieldtype from being pulled above the sidebar nav [#12961](https://github.com/statamic/cms/issues/12961) by @JayGeorge
- Show hidden fieldtype in form submission [#12970](https://github.com/statamic/cms/issues/12970) by @jasonvarga



## 6.0.0-alpha.15 (2025-10-24)

### What's new
- Passkeys [#9239](https://github.com/statamic/cms/issues/9239) by @ryanmitchell
- Bladeless widgets [#12801](https://github.com/statamic/cms/issues/12801) by @duncanmcclean

### What's fixed
- Flatten badges by default [#12834](https://github.com/statamic/cms/issues/12834) by @jackmcdade
- Fix badge button style when used as link or button [9566dcec4](https://github.com/statamic/cms/commit/9566dcec4) by @jackmcdade
- Fix week hour format [#12844](https://github.com/statamic/cms/issues/12844) by @jasonvarga
- Improve replicator preview [#12841](https://github.com/statamic/cms/issues/12841) by @JayGeorge
- Remove `getting_started` widget from `cp` config [#12852](https://github.com/statamic/cms/issues/12852) by @duncanmcclean
- Add `HandleInertiaRequests` middleware to frontend auth routes [#12854](https://github.com/statamic/cms/issues/12854) by @duncanmcclean
- Fix empty dashboard [#12851](https://github.com/statamic/cms/issues/12851) by @duncanmcclean
- Convert collection create page to Inertia [#12853](https://github.com/statamic/cms/issues/12853) by @duncanmcclean
- Bard tweaks [#12850](https://github.com/statamic/cms/issues/12850) by @JayGeorge
- Fix text bottom margin in table cell [#12849](https://github.com/statamic/cms/issues/12849) by @JayGeorge
- Add `show_mode_label` option to code fieldtype [#12848](https://github.com/statamic/cms/issues/12848) by @duncanmcclean
- Dark mode tweaks [#12843](https://github.com/statamic/cms/issues/12843) by @JayGeorge
- Move JS initialization earlier [#12856](https://github.com/statamic/cms/issues/12856) by @jasonvarga
- Combobox: Only render `selected-option` slot when there's a selected option [#12847](https://github.com/statamic/cms/issues/12847) by @duncanmcclean
- Set the default dated collections view to list [#12839](https://github.com/statamic/cms/issues/12839) by @JayGeorge
- Add replicator set above first set [#12838](https://github.com/statamic/cms/issues/12838) by @JayGeorge
- Bard sets fix inset pseudo content from blocking pointer events [#12837](https://github.com/statamic/cms/issues/12837) by @JayGeorge
- Publish Container should watch changes to `modifiedFields` prop [#12830](https://github.com/statamic/cms/issues/12830) by @duncanmcclean
- Fix combobox z-index in modals [#12829](https://github.com/statamic/cms/issues/12829) by @JayGeorge
- Bard reading time [#12836](https://github.com/statamic/cms/issues/12836) by @JayGeorge
- Fix css compilation issues [#12833](https://github.com/statamic/cms/issues/12833) by @JayGeorge
- Persistent sidebar collapse icon [#12846](https://github.com/statamic/cms/issues/12846) by @JayGeorge
- Fix css border-image compilation clash [3257369f3](https://github.com/statamic/cms/commit/3257369f3) by @jackmcdade
- Convert collection scaffold page to Inertia [#12826](https://github.com/statamic/cms/issues/12826) by @duncanmcclean



## 6.0.0-alpha.14 (2025-10-21)

### What's fixed
- Default content bg [#12769](https://github.com/statamic/cms/issues/12769) by @JayGeorge
- Fix failing test [#12802](https://github.com/statamic/cms/issues/12802) by @duncanmcclean
- "Visit URL" link should open in a new tab [#12797](https://github.com/statamic/cms/issues/12797) by @duncanmcclean
- Replace `<a>` tags with Inertia's `<Link>` component [#12796](https://github.com/statamic/cms/issues/12796) by @duncanmcclean
- Inertia-fy empty dashboard [#12793](https://github.com/statamic/cms/issues/12793) by @jasonvarga
- Fix missing props on entry create form [#12794](https://github.com/statamic/cms/issues/12794) by @duncanmcclean
- Make widget titles linkable [#12799](https://github.com/statamic/cms/issues/12799) by @duncanmcclean
- Handle dirty state in the user wizard [#12792](https://github.com/statamic/cms/issues/12792) by @duncanmcclean
- Configuration screen fixes [#12800](https://github.com/statamic/cms/issues/12800) by @JayGeorge
- Contain overscroll in calendar posts [#12786](https://github.com/statamic/cms/issues/12786) by @JayGeorge
- Stack fixes [#12783](https://github.com/statamic/cms/issues/12783) by @JayGeorge
- Fix duplicate impersonating badges in user dropdown [#12789](https://github.com/statamic/cms/issues/12789) by @duncanmcclean
- Fix inactive tab text color legibility [#12784](https://github.com/statamic/cms/issues/12784) by @JayGeorge
- Fix calendar cell aspect ratio in safari [#12787](https://github.com/statamic/cms/issues/12787) by @JayGeorge
- Fix missing validation errors & redirects in production [#12795](https://github.com/statamic/cms/issues/12795) by @duncanmcclean
- Delete unused Blade views [#12785](https://github.com/statamic/cms/issues/12785) by @duncanmcclean
- Calendar narrow rows only for higher viewports [#12788](https://github.com/statamic/cms/issues/12788) by @JayGeorge
- French translations [#12807](https://github.com/statamic/cms/issues/12807) by @ebeauchamps
- Fix stack inset [#12812](https://github.com/statamic/cms/issues/12812) by @JayGeorge
- Fix x position [#12814](https://github.com/statamic/cms/issues/12814) by @JayGeorge
- `AddonTestCase` should load Inertia's `ServiceProvider` [#12815](https://github.com/statamic/cms/issues/12815) by @duncanmcclean
- Improve sidebar nav performance [#12816](https://github.com/statamic/cms/issues/12816) by @JayGeorge
- CP Nav Customisation - Add missing show item icon [#12818](https://github.com/statamic/cms/issues/12818) by @JayGeorge
- List fieldtype border radius [#12817](https://github.com/statamic/cms/issues/12817) by @JayGeorge
- Calendar entries dark mode [#12811](https://github.com/statamic/cms/issues/12811) by @JayGeorge
- Fix column layout for publish fields [#12813](https://github.com/statamic/cms/issues/12813) by @JayGeorge
- Decouple CSRF token from nocache script [#11014](https://github.com/statamic/cms/issues/11014) by @aerni



## 6.0.0-alpha.13 (2025-10-16)

### What's new
- Collection Calendar mode [#12597](https://github.com/statamic/cms/issues/12597) by @jackmcdade
- Inertia fixes and additions [#12747](https://github.com/statamic/cms/issues/12747) by @jasonvarga
- Allow extra config on ALL fieldtypes [#12722](https://github.com/statamic/cms/issues/12722) by @ryanmitchell

### What's fixed
- Fix button tag/target logic [#12715](https://github.com/statamic/cms/issues/12715) by @jasonvarga
- Fix user in email utility [#12726](https://github.com/statamic/cms/issues/12726) by @jasonvarga
- Fix error from `RelationshipInput` when items aren't displayed [#12745](https://github.com/statamic/cms/issues/12745) by @duncanmcclean
- Pluralize "Draft" on collection listings [#12740](https://github.com/statamic/cms/issues/12740) by @duncanmcclean
- Inertia-fy Duplicate IDs page [#12742](https://github.com/statamic/cms/issues/12742) by @duncanmcclean
- Prevent combobox dropdown opening when disabled [#12746](https://github.com/statamic/cms/issues/12746) by @duncanmcclean
- Fix error when augmenting icon field [#12741](https://github.com/statamic/cms/issues/12741) by @duncanmcclean
- Fix invisible audio player in asset editor [#12735](https://github.com/statamic/cms/issues/12735) by @daun
- Match Markdown footer border color with header [#12728](https://github.com/statamic/cms/issues/12728) by @helloDanuk
- Container shade [#12749](https://github.com/statamic/cms/issues/12749) by @JayGeorge
- Improve Nav icon ux [#12752](https://github.com/statamic/cms/issues/12752) by @JayGeorge
- Consistent stacks [#12754](https://github.com/statamic/cms/issues/12754) by @JayGeorge
- Use object-contain instead of object-cover in the thumbnail view [#12755](https://github.com/statamic/cms/issues/12755) by @JayGeorge
- Improve live preview sidebar [#12756](https://github.com/statamic/cms/issues/12756) by @JayGeorge
- Maps z-index values across the CP to variables [#12617](https://github.com/statamic/cms/issues/12617) by @JayGeorge
- Improve collection listing badges [#12753](https://github.com/statamic/cms/issues/12753) by @JayGeorge
- Display available preview in asset editor [#12734](https://github.com/statamic/cms/issues/12734) by @daun
- Publish field component changes [#12743](https://github.com/statamic/cms/issues/12743) by @duncanmcclean
- Stacks facelift [#12761](https://github.com/statamic/cms/issues/12761) by @jackmcdade
- Translate "Saved" string when saving user [#12762](https://github.com/statamic/cms/issues/12762) by @duncanmcclean
- Export Inertia's `usePoll` composable [#12764](https://github.com/statamic/cms/issues/12764) by @duncanmcclean
- Remove Drawer Component [#12766](https://github.com/statamic/cms/issues/12766) by @jasonvarga
- Bard sticky stuck toolbar [#12767](https://github.com/statamic/cms/issues/12767) by @JayGeorge
- Field toolbar fixes [#12768](https://github.com/statamic/cms/issues/12768) by @JayGeorge
- Improve scrolling cut-off point on the page editor [#12770](https://github.com/statamic/cms/issues/12770) by @JayGeorge
- German translations [#12733](https://github.com/statamic/cms/issues/12733) by @helloDanuk



## 6.0.0-alpha.12 (2025-10-10)

### What's fixed
- Go back to v5 style config fields [#12700](https://github.com/statamic/cms/issues/12700) by @jackmcdade
- Fix inconsistent spacing in cp config [#12677](https://github.com/statamic/cms/issues/12677) by @duncanmcclean
- Inertia-fy Forms [#12676](https://github.com/statamic/cms/issues/12676) by @jasonvarga
- Nav items with `target="_blank"` shouldn't be Inertia Links [#12683](https://github.com/statamic/cms/issues/12683) by @duncanmcclean
- Fix Reupload Asset action [#12689](https://github.com/statamic/cms/issues/12689) by @duncanmcclean
- Change wording of "Submit" button in nav page editor [#12688](https://github.com/statamic/cms/issues/12688) by @duncanmcclean
- Fix deletion modals on structure trees [#12687](https://github.com/statamic/cms/issues/12687) by @duncanmcclean
- Tweak config of set preview asset field [#12684](https://github.com/statamic/cms/issues/12684) by @duncanmcclean
- Mobile - fix a tiny bit of overflow on the dashboard widget view [125224fd5](https://github.com/statamic/cms/commit/125224fd5) by @JayGeorge 
- Fix missing page titles [#12682](https://github.com/statamic/cms/issues/12682) by @duncanmcclean
- Fix inertia pro logic [#12692](https://github.com/statamic/cms/issues/12692) by @jasonvarga
- Date Picker: Avoid passing current time when time is disabled [#12686](https://github.com/statamic/cms/issues/12686) by @duncanmcclean
- Fix field / date filtering [#12696](https://github.com/statamic/cms/issues/12696) by @jasonvarga
- Responsive improvements [#12697](https://github.com/statamic/cms/issues/12697) by @JayGeorge
- Allow initializing values into entry create form [#12699](https://github.com/statamic/cms/issues/12699) by @jasonvarga
- Markdown fieldtype - Remove/Comment out the purple-ish selection colo… [#12693](https://github.com/statamic/cms/issues/12693) by @JayGeorge
- Target group buttons _only_ in the floating toolbar [#12707](https://github.com/statamic/cms/issues/12707) by @JayGeorge
- Pass existing data into asset thumbnail hook [#12702](https://github.com/statamic/cms/issues/12702) by @daun
- Fix front-end 2FA pages [#12711](https://github.com/statamic/cms/issues/12711) by @jasonvarga
- Utility tweaks [#12712](https://github.com/statamic/cms/issues/12712) by @jasonvarga
- French translations [#12706](https://github.com/statamic/cms/issues/12706) by @ebeauchamps
- Dark mode improvements [#12691](https://github.com/statamic/cms/issues/12691) by @JayGeorge



## 6.0.0-alpha.11 (2025-10-07)

### What's new
- JS API fixes and adjustments [#12665](https://github.com/statamic/cms/issues/12665) by @jasonvarga
- Inertia-fy Utilities [#12674](https://github.com/statamic/cms/issues/12674) by @jasonvarga
- Inertia-fy the blueprints and fieldsets areas [#12656](https://github.com/statamic/cms/issues/12656) by @jasonvarga

### What's fixed
- Inertia toast handling [#12670](https://github.com/statamic/cms/issues/12670) by @jasonvarga
- Bard sticky floating toolbar fixes [#12661](https://github.com/statamic/cms/issues/12661) by @JayGeorge
- If you're focused on a checkbox, Enter now submits the nearest form.  [#12671](https://github.com/statamic/cms/issues/12671) by @jackmcdade
- Fix missing site name in header [#12673](https://github.com/statamic/cms/issues/12673) by @jasonvarga
- Fix translations [#12666](https://github.com/statamic/cms/issues/12666) by @jasonvarga
- Move blade badge to header [#12669](https://github.com/statamic/cms/issues/12669) by @jasonvarga
- Global site selector should only be visible when you have > 1 site [#12655](https://github.com/statamic/cms/issues/12655) by @duncanmcclean
- Make the Globals index look like the other indexes [aceb87731](https://github.com/statamic/cms/commit/aceb87731)
- Fix select/combobox chevron overflow [247d4d143](https://github.com/statamic/cms/commit/247d4d143)
- Fix drop-to-upload ui [7fd35d50c](https://github.com/statamic/cms/commit/7fd35d50c)
- French translations [#12672](https://github.com/statamic/cms/issues/12672) by @ebeauchamps



## 6.0.0-alpha.10 (2025-10-03)

### What's new
- Inertia [#12610](https://github.com/statamic/cms/issues/12610) by @jasonvarga
- Replicator and Bard Set Preview Images [#12532](https://github.com/statamic/cms/issues/12532) by @jasonvarga
- Improve stack saving ux [#12606](https://github.com/statamic/cms/issues/12606) by @JayGeorge
- Ability to use custom components & hide "Run action" button in action modals [#12612](https://github.com/statamic/cms/issues/12612) by @duncanmcclean

### What's fixed
- Improve send password reset modal [#12577](https://github.com/statamic/cms/issues/12577) by @JayGeorge
- Asset table fixes for Safari [#12575](https://github.com/statamic/cms/issues/12575) by @JayGeorge
- Use new Avatar component in User Listing [#12576](https://github.com/statamic/cms/issues/12576) by @JayGeorge
- Make the Avatar gradient mesh more readable / AA compliant [#12579](https://github.com/statamic/cms/issues/12579) by @JayGeorge
- Scrollable modals [#12580](https://github.com/statamic/cms/issues/12580) by @jackmcdade
- Fix table container rounded corners [#12581](https://github.com/statamic/cms/issues/12581) by @jackmcdade
- Improve relationship field padding [#12604](https://github.com/statamic/cms/issues/12604) by @JayGeorge
- Fix breadcrumb dropdown with plurals including apostrophes. [#12602](https://github.com/statamic/cms/issues/12602) by @Frank-L93
- Remove stacked rounded corners [#12599](https://github.com/statamic/cms/issues/12599) by @JayGeorge
- Make radio and checkbox options consistent [#12596](https://github.com/statamic/cms/issues/12596) by @JayGeorge
- Fix inability to move a page with children to another top-level position [#12582](https://github.com/statamic/cms/issues/12582) by @jackmcdade
- Fix the custom "create entry" button in card view [#12598](https://github.com/statamic/cms/issues/12598) by @JayGeorge
- Text color on disabled buttons [#12573](https://github.com/statamic/cms/issues/12573) by @JayGeorge
- Fix global site selector popping in [#12578](https://github.com/statamic/cms/issues/12578) by @JayGeorge
- Bard slash command for single set [#12595](https://github.com/statamic/cms/issues/12595) by @JayGeorge
- Sticky blueprint heading [#12608](https://github.com/statamic/cms/issues/12608) by @JayGeorge
- Rearrange collections index modes [#12616](https://github.com/statamic/cms/issues/12616) by @jackmcdade
- Improve Assets loading with skeleton [#12615](https://github.com/statamic/cms/issues/12615) by @JayGeorge
- Prevent panel transparency [#12637](https://github.com/statamic/cms/issues/12637) by @JayGeorge
- Sticky toolbars [#12632](https://github.com/statamic/cms/issues/12632) by @JayGeorge
- Bard icon consistency [#12623](https://github.com/statamic/cms/issues/12623) by @JayGeorge
- New folder placeholder length [#12621](https://github.com/statamic/cms/issues/12621) by @JayGeorge
- Relationship fields fix space after colon [#12614](https://github.com/statamic/cms/issues/12614) by @JayGeorge
- Toast shouldnt fire on row actions when message === false [#12611](https://github.com/statamic/cms/issues/12611) by @ryanmitchell
- Sticky table fixes [#12618](https://github.com/statamic/cms/issues/12618) by @JayGeorge
- Fix inconsistent gray border widths [#12620](https://github.com/statamic/cms/issues/12620) by @JayGeorge
- Wire up more Inertia pages [#12646](https://github.com/statamic/cms/issues/12646) by @jasonvarga
- pass action and values to component [#12641](https://github.com/statamic/cms/issues/12641) by @ryanmitchell
- Fix set picker regressions [#12645](https://github.com/statamic/cms/issues/12645) by @jackmcdade
- Page tree node transitions [#12640](https://github.com/statamic/cms/issues/12640) by @JayGeorge
- Container queries for publish fields [#12644](https://github.com/statamic/cms/issues/12644) by @JayGeorge
- Remove header starting style [#12639](https://github.com/statamic/cms/issues/12639) by @JayGeorge
- Bard floating toolbar mode fix container focus state [#12594](https://github.com/statamic/cms/issues/12594) by @JayGeorge
- Fix PSR4 warning from `SetupCpViteTest` [#12647](https://github.com/statamic/cms/issues/12647) by @duncanmcclean
- Fix "Create Entry" button in collection grid view [#12652](https://github.com/statamic/cms/issues/12652) by @duncanmcclean
- Make `Save` toast message translatable [#12648](https://github.com/statamic/cms/issues/12648) by @duncanmcclean
- Track dirty state when editing fieldsets [#12651](https://github.com/statamic/cms/issues/12651) by @duncanmcclean
- Wire up `PublishForm::make()` as an Inertia page [#12650](https://github.com/statamic/cms/issues/12650) by @duncanmcclean
- Wire up architectural line backgrounds in Inertia [#12653](https://github.com/statamic/cms/issues/12653) by @jasonvarga
- Fix reordering in asset fieldtype's grid view [#12654](https://github.com/statamic/cms/issues/12654) by @duncanmcclean
- German translations [#12587](https://github.com/statamic/cms/issues/12587) by @helloDanuk
- French translations [#12583](https://github.com/statamic/cms/issues/12583) by @ebeauchamps
- French translations [#12633](https://github.com/statamic/cms/issues/12633) by @ebeauchamps



## 6.0.0-alpha.9 (2025-09-24)

### What's new
- Blade Component Support in Antlers [#12424](https://github.com/statamic/cms/issues/12424) by @JohnathonKoster
- Avatar component [#12194](https://github.com/statamic/cms/issues/12194) by @martyf
- Update `make:fieldtype` stubs [#12533](https://github.com/statamic/cms/issues/12533) by @duncanmcclean
- Update `make:widget` stub [#12521](https://github.com/statamic/cms/issues/12521) by @duncanmcclean

### What's fixed

- Border radius inception [#12571](https://github.com/statamic/cms/issues/12571) by @JayGeorge
- Fix JS package tests [#12572](https://github.com/statamic/cms/issues/12572) by @jasonvarga
- Fix "Contained data table" styling [#12556](https://github.com/statamic/cms/issues/12556) by @JayGeorge
- Smoother page loading, mostly for Firefox [#12568](https://github.com/statamic/cms/issues/12568) by @JayGeorge
- Fix license rows [#12569](https://github.com/statamic/cms/issues/12569) by @JayGeorge
- Remove create child entry separator [#12570](https://github.com/statamic/cms/issues/12570) by @JayGeorge
- Bard toolbar fixes [#12543](https://github.com/statamic/cms/issues/12543) by @JayGeorge
- Make "Cancel" in ConfirmationModal translatable [#12539](https://github.com/statamic/cms/issues/12539) by @duncanmcclean
- Fix JS errors caused by single quotes in translations [#12541](https://github.com/statamic/cms/issues/12541) by @duncanmcclean
- Fix button text on password reset page [#12540](https://github.com/statamic/cms/issues/12540) by @duncanmcclean
- Make Origin dropdown clearable on Global Set settings [#12542](https://github.com/statamic/cms/issues/12542) by @duncanmcclean
- Fake breadcrumb keyboard focus [#12545](https://github.com/statamic/cms/issues/12545) by @JayGeorge
- Fix a few focus states in the global header [#12546](https://github.com/statamic/cms/issues/12546) by @JayGeorge
- Assets upload icon spacing [#12550](https://github.com/statamic/cms/issues/12550) by @JayGeorge
- Improve combobox legibility to pass AA [#12544](https://github.com/statamic/cms/issues/12544) by @JayGeorge
- Fix relationship input size edge cases [#12549](https://github.com/statamic/cms/issues/12549) by @jackmcdade
- Checkbox item component shouldnt have required value prop [#12534](https://github.com/statamic/cms/issues/12534) by @jasonvarga
- Match whereJsonContains to how Laravel handles it [#11117](https://github.com/statamic/cms/issues/11117) by @ryanmitchell
- Hot-reload contents of Live Preview embed [#11982](https://github.com/statamic/cms/issues/11982) by @duncanmcclean
- Add `@vitejs/plugin-vue` dependency to package [#12531](https://github.com/statamic/cms/issues/12531) by @duncanmcclean
- Replace tailwind/typography [#12516](https://github.com/statamic/cms/issues/12516) by @JayGeorge
- Improve Combobox performance [#12499](https://github.com/statamic/cms/issues/12499) by @duncanmcclean
- Add dependencies to UI package [#12512](https://github.com/statamic/cms/issues/12512) by @duncanmcclean
- Ensure field names are always left-aligned in blueprint builder [#12501](https://github.com/statamic/cms/issues/12501) by @duncanmcclean
- Fix publish form actions showing at bottom when sidebar is visible [#12509](https://github.com/statamic/cms/issues/12509) by @duncanmcclean
- Fix global site selector [#12497](https://github.com/statamic/cms/issues/12497) by @duncanmcclean
- Improve List fieldtype in dark mode [#12495](https://github.com/statamic/cms/issues/12495) by @duncanmcclean
- Fix translations in relationship selector [#12498](https://github.com/statamic/cms/issues/12498) by @duncanmcclean
- Add `clearable` option to Dictionary fieldtype [#12506](https://github.com/statamic/cms/issues/12506) by @duncanmcclean
- Make template & layout dropdowns clearable [#12505](https://github.com/statamic/cms/issues/12505) by @duncanmcclean
- Ensure publish form actions are visible on smaller screens [#12500](https://github.com/statamic/cms/issues/12500) by @duncanmcclean
- Improve term template instructions [#12507](https://github.com/statamic/cms/issues/12507) by @duncanmcclean
- Correct select icon and spacing [#12486](https://github.com/statamic/cms/issues/12486) by @martyf
- Fix typo in navigation blueprint breadcrumb [#12494](https://github.com/statamic/cms/issues/12494) by @duncanmcclean
- Correct Grid fieldtype deleting row condition [#12488](https://github.com/statamic/cms/issues/12488) by @martyf
- Replace page tree ui/tooltips with regular directive tooltips. [9859261fc](https://github.com/statamic/cms/commit/9859261fc) by @jackmcdade
- Section toggle is now a button for a11y. [4b1fb74b3](https://github.com/statamic/cms/commit/4b1fb74b3) by @jackmcdade
- German translations [#12529](https://github.com/statamic/cms/issues/12529) by @helloDanuk
- French translations [#12493](https://github.com/statamic/cms/issues/12493) by @ebeauchamps



## 6.0.0-alpha.8 (2025-09-17)

### What's new
- Smoother page loads using animation [#12454](https://github.com/statamic/cms/issues/12454) by @JayGeorge
- Add `setup-cp-vite` command [#12056](https://github.com/statamic/cms/issues/12056) by @duncanmcclean
- Add `prepend` and `append` options to Float fieldtype [#12476](https://github.com/statamic/cms/issues/12476) by @duncanmcclean

### What's fixed
- Add missing architectural lines to navigation > getting started screen [#12468](https://github.com/statamic/cms/issues/12468) by @JayGeorge
- Bard focus states [#12360](https://github.com/statamic/cms/issues/12360) by @JayGeorge
- Collection grid missing v-for key [#12477](https://github.com/statamic/cms/issues/12477) by @martyf
- Ensure "Stop Impersonating" string is translated correctly [#12456](https://github.com/statamic/cms/issues/12456) by @duncanmcclean
- Combobox shouldn't be disabled when max selections limit has been reached [#12472](https://github.com/statamic/cms/issues/12472) by @duncanmcclean
- Make bard buttons setting responsive [#12474](https://github.com/statamic/cms/issues/12474) by @jacksleight
- Combobox: Fix search input focus [#12471](https://github.com/statamic/cms/issues/12471) by @duncanmcclean
- Fix permission labels not being localized correctly [#12316](https://github.com/statamic/cms/issues/12316) by @duncanmcclean
- Add tests for the `Combobox` component [#12174](https://github.com/statamic/cms/issues/12174) by @duncanmcclean
- Add `cursor-pointer` to Create Form links [#12453](https://github.com/statamic/cms/issues/12453) by @duncanmcclean
- Fix licensing table [#12429](https://github.com/statamic/cms/issues/12429) by @duncanmcclean
- Textareas should autosize [#12435](https://github.com/statamic/cms/issues/12435) by @duncanmcclean
- Hide "Customize Columns" button in Grid mode [#12448](https://github.com/statamic/cms/issues/12448) by @duncanmcclean
- Optimize PageTree performance issues with larger collections [#12434](https://github.com/statamic/cms/issues/12434) by @o1y
- French translations [#12430](https://github.com/statamic/cms/issues/12430) by @ebeauchamps
- Validation error shouldn't be thrown when asset container has value [#12437](https://github.com/statamic/cms/issues/12437) by @duncanmcclean
- Fix string on terms empty state [#12447](https://github.com/statamic/cms/issues/12447) by @duncanmcclean
- Fix icon in field settings stack [#12436](https://github.com/statamic/cms/issues/12436) by @duncanmcclean
- Fix validation errors not showing for relationship fieldtypes [#12438](https://github.com/statamic/cms/issues/12438) by @duncanmcclean
- Improve folder empty states in asset browser [#12452](https://github.com/statamic/cms/issues/12452) by @duncanmcclean
- Add `target` and `variant` props to Context Item component [#12451](https://github.com/statamic/cms/issues/12451) by @duncanmcclean
- Fix adding nav items from empty state [#12463](https://github.com/statamic/cms/issues/12463) by @duncanmcclean
- Ensure nav customizations apply to breadcrumbs [#12460](https://github.com/statamic/cms/issues/12460) by @duncanmcclean
- Fix Grid fieldtype's table mode [#12439](https://github.com/statamic/cms/issues/12439) by @duncanmcclean
- "Imported from: ..." translation should include variable [#12455](https://github.com/statamic/cms/issues/12455) by @duncanmcclean
- Make translator tool look in the ui package [#12423](https://github.com/statamic/cms/issues/12423) by @jasonvarga



## 6.0.0-alpha.7 (2025-09-12)

### What's new
- Standalone UI package etc [#12329](https://github.com/statamic/cms/issues/12329) by @jasonvarga
- Command palette `keys` API and display [#12241](https://github.com/statamic/cms/issues/12241) by @jesseleite
- URL trailing slash normalizations and support for enforcing them [#11840](https://github.com/statamic/cms/issues/11840) by @jesseleite
- Drawer UI component [#12215](https://github.com/statamic/cms/issues/12215) by @jackmcdade

### What's fixed
- Require Bard container when image button is enabled [#12238](https://github.com/statamic/cms/issues/12238) by @godismyjudge95
- Fix site selectors [#12411](https://github.com/statamic/cms/issues/12411) by @duncanmcclean
- Page Tree now remembers collapseAll and expandAll [ddda9f48d](https://github.com/statamic/cms/commit/ddda9f48d) by @jackmcdade
- ColorFieldtype now stores updated values when you click away. [b97ed4fb5](https://github.com/statamic/cms/commit/b97ed4fb5) by @jackmcdade
- Improve collection grid listing in multisite [#12324](https://github.com/statamic/cms/issues/12324) by @duncanmcclean
- Fix locales dictionary on Windows [#12407](https://github.com/statamic/cms/issues/12407) by @duncanmcclean
- Fix combobox dropdown not showing in modals [#12158](https://github.com/statamic/cms/issues/12158) by @duncanmcclean
- Fix "ESC" key to dismiss the command palette when Bard is on the page [#12394](https://github.com/statamic/cms/issues/12394) by @duncanmcclean
- Restore breadcrumb hover padding [b5431a009](https://github.com/statamic/cms/commit/b5431a009) by @JayGeorge
- Pressing meta + enter on command palette should open new window [#12389](https://github.com/statamic/cms/issues/12389) by @ryanmitchell
- Fix Live Preview popout [#12366](https://github.com/statamic/cms/issues/12366) by @duncanmcclean
- Simplify Button groups [#12327](https://github.com/statamic/cms/issues/12327) by @JayGeorge
- Global header - switch out grey text colors in favour of faded white colors so that theming looks better [#12405](https://github.com/statamic/cms/issues/12405) by @JayGeorge
- Tone down global search background opacity so it works better with different colors [#12414](https://github.com/statamic/cms/issues/12414) by @JayGeorge
- Change from text-balance to text-pretty [#12403](https://github.com/statamic/cms/issues/12403) by @helloDanuk
- Breadcrumb hover padding [#12408](https://github.com/statamic/cms/issues/12408) by @JayGeorge
- Fix position of revisions "View History" button [#12406](https://github.com/statamic/cms/issues/12406) by @duncanmcclean
- Switch hover state from blue-500 to blue-600 to hit AA for accessibility [#12409](https://github.com/statamic/cms/issues/12409) by @JayGeorge
- Fix field label tooltip [#12410](https://github.com/statamic/cms/issues/12410) by @duncanmcclean
- Increase contrast for localizable toggle [#12413](https://github.com/statamic/cms/issues/12413) by @JayGeorge
- Assets Fieldtype: Clicking on filename should select asset [#12383](https://github.com/statamic/cms/issues/12383) by @duncanmcclean
- Add code accent for dark mode and tweak light mode values [#12398](https://github.com/statamic/cms/issues/12398) by @JayGeorge
- Fix folder svg [#12415](https://github.com/statamic/cms/issues/12415) by @jasonvarga
- Fix double svg in icon component [#12412](https://github.com/statamic/cms/issues/12412) by @jasonvarga
- Make 'Enter text...' translatable [#12401](https://github.com/statamic/cms/issues/12401) by @helloDanuk
- Fix header dark mode when subheading is present [12c0fee15](https://github.com/statamic/cms/commit/12c0fee15) by @jackmcdade
- Improve the way that the Asset Field type keeps important information visible [#12396](https://github.com/statamic/cms/issues/12396) by @JayGeorge
- Improve asset fieldtype tiles and rows [#12397](https://github.com/statamic/cms/issues/12397) by @jackmcdade
- Icon changes, bring back custom set icons [#12286](https://github.com/statamic/cms/issues/12286) by @duncanmcclean
- Fix discarding nav items [#12390](https://github.com/statamic/cms/issues/12390) by @duncanmcclean
- Table styling [#12367](https://github.com/statamic/cms/issues/12367) by @JayGeorge
- German translations [#12370](https://github.com/statamic/cms/issues/12370) by @helloDanuk
- Make "Save" translatable on publish forms [#12375](https://github.com/statamic/cms/issues/12375) by @duncanmcclean
- Fix uploading via the asset fieldtype [#12379](https://github.com/statamic/cms/issues/12379) by @duncanmcclean
- Improve licensing layout and fix little dot [#12381](https://github.com/statamic/cms/issues/12381) by @JayGeorge
- Asset button text alignment [#12382](https://github.com/statamic/cms/issues/12382) by @JayGeorge
- Asset UI tweaks [#12384](https://github.com/statamic/cms/issues/12384) by @JayGeorge
- Make 'Select...' translatable [#12369](https://github.com/statamic/cms/issues/12369) by @helloDanuk
- Add some gap between Bard icons, for when they are "pressed" [#12368](https://github.com/statamic/cms/issues/12368) by @JayGeorge
- Improve the difference between the `data-ui-subheading` and the heading [#12268](https://github.com/statamic/cms/issues/12268) by @JayGeorge



## 6.0.0-alpha.6 (2025-09-08)

### What's fixed
- Bring back entry_count translation [#12364](https://github.com/statamic/cms/issues/12364) by @jasonvarga
- Prevent PSR-4 warnings [#12348](https://github.com/statamic/cms/issues/12348) by @duncanmcclean
- Differentiate dangerous actions in bulk actions toolbar [#12300](https://github.com/statamic/cms/issues/12300) by @duncanmcclean
- Selected assets shouldn't be cleared when editing assets [#12301](https://github.com/statamic/cms/issues/12301) by @duncanmcclean
- Separate the string 'Expand' for better translations [#12357](https://github.com/statamic/cms/issues/12357) by @helloDanuk
- Make active buttons in a group field type look pressed rather than a primary button [#12305](https://github.com/statamic/cms/issues/12305) by @JayGeorge
- Asset field responsiveness [#12303](https://github.com/statamic/cms/issues/12303) by @JayGeorge
- Fix too many backticks in markdown cheatsheet [#12358](https://github.com/statamic/cms/issues/12358) by @duncanmcclean
- Replicator improvements including Bard replicators [#12361](https://github.com/statamic/cms/issues/12361) by @JayGeorge
- Apply Inter more selectively in Bard [#12363](https://github.com/statamic/cms/issues/12363) by @JayGeorge
- Separate the string 'Link' for better translations [#12359](https://github.com/statamic/cms/issues/12359) by @helloDanuk
- Fix missing fieldtype icons [#12304](https://github.com/statamic/cms/issues/12304) by @duncanmcclean
- Dutch translations [#12356](https://github.com/statamic/cms/issues/12356) by @Frank-L93
- Focal Point Editor tweaks [#12302](https://github.com/statamic/cms/issues/12302) by @duncanmcclean
- Remove some unused translations [#12306](https://github.com/statamic/cms/issues/12306) by @helloDanuk
- Fix translation in docs callout [#12311](https://github.com/statamic/cms/issues/12311) by @duncanmcclean
- Fix errors not showing on two factor setup modal [#12313](https://github.com/statamic/cms/issues/12313) by @duncanmcclean
- Adjust the sidebar position for RTL mode [#12335](https://github.com/statamic/cms/issues/12335) by @tao
- Add translations in command palette [#12320](https://github.com/statamic/cms/issues/12320) by @helloDanuk
- Invert text colour of Markdown Cheatsheet in dark mode [#12322](https://github.com/statamic/cms/issues/12322) by @duncanmcclean
- Fix missing translation in Assets & Files fieldtypes [#12325](https://github.com/statamic/cms/issues/12325) by @duncanmcclean
- Allow localization to be selected from ComboBox [#12337](https://github.com/statamic/cms/issues/12337) by @tao
- Take `initialPerPage` into account when rendering widget skeleton [#12326](https://github.com/statamic/cms/issues/12326) by @duncanmcclean
- Border radius fixes for the main containers [#12344](https://github.com/statamic/cms/issues/12344) by @JayGeorge
- Fix translation in Code Fieldtype [#12345](https://github.com/statamic/cms/issues/12345) by @duncanmcclean
- Pass placeholder to search input as a string, not a variable [#12323](https://github.com/statamic/cms/issues/12323) by @duncanmcclean
- Left align table heads e.g. Checkbox field type key/value headings [#12346](https://github.com/statamic/cms/issues/12346) by @JayGeorge
- Make sure field actions do not inherit bottom margin [#12349](https://github.com/statamic/cms/issues/12349) by @JayGeorge
- Checkboxes fieldtype: Option value should be a "label" [#12350](https://github.com/statamic/cms/issues/12350) by @duncanmcclean
- Integer fieldtype: Adjust config field widths [#12351](https://github.com/statamic/cms/issues/12351) by @duncanmcclean
- Popovers shouldn't use fixed widths, to account for localization [#12352](https://github.com/statamic/cms/issues/12352) by @duncanmcclean
- Add translation for "Search..." in German [#12317](https://github.com/statamic/cms/issues/12317) by @duncanmcclean
- Add missing fieldtype titles to translator [#12343](https://github.com/statamic/cms/issues/12343) by @helloDanuk
- Make Base & Large translatable in width field type [#12340](https://github.com/statamic/cms/issues/12340) by @helloDanuk
- Make 'Clear' translatable in Filters.vue [#12331](https://github.com/statamic/cms/issues/12331) by @helloDanuk
- Radio items can now be disabled [#12319](https://github.com/statamic/cms/issues/12319) by @jackmcdade
- Fix German entry count translation [#12296](https://github.com/statamic/cms/issues/12296) by @daun
- Fix Select/Combobox icon [ae5b544fd](https://github.com/statamic/cms/commit/ae5b544fd) by @jackmcdade



## 6.0.0-alpha.5 (2025-09-04)

### What's new
- REST API Authentication [#12051](https://github.com/statamic/cms/issues/12051) by @duncanmcclean
- Bard adjustments [#12240](https://github.com/statamic/cms/issues/12240) by @jasonvarga
- Make `container` available in custom field conditions [#12277](https://github.com/statamic/cms/issues/12277) by @duncanmcclean
- Updated asset and folder permissions [#12281](https://github.com/statamic/cms/issues/12281) by @jasonvarga
- Addon setting helper [#12244](https://github.com/statamic/cms/issues/12244) by @edalzell
- Themeable global header [#12214](https://github.com/statamic/cms/issues/12214) by @jackmcdade
- Redesign trial mode banner [#12239](https://github.com/statamic/cms/issues/12239) by @jackmcdade
- Fleshing out command palette actions [#12140](https://github.com/statamic/cms/issues/12140) by @jesseleite

### What's fixed

- Replicator - change the set picker to be in the center when in between blocks, but left when under the "Add Block" button [4de68783d](https://github.com/statamic/cms/commit/4de68783d) by @JayGeorge
- Respect configured sort column & direction on collection index [#12234](https://github.com/statamic/cms/issues/12234) by @duncanmcclean
- Table fixes for Safari and Firefox [#12233](https://github.com/statamic/cms/issues/12233) by @JayGeorge
- Third-party fieldtypes should be able to use first-party icons [#12291](https://github.com/statamic/cms/issues/12291) by @duncanmcclean
- German translations [#12252](https://github.com/statamic/cms/issues/12252) by @helloDanuk
- Add `cursor-pointer` to replicator set headers & set picker [#12236](https://github.com/statamic/cms/issues/12236) by @duncanmcclean
- Prepend append consistency [#12272](https://github.com/statamic/cms/issues/12272) by @JayGeorge
- Fix errors from BardFieldtype when closing Live Preview [#12275](https://github.com/statamic/cms/issues/12275) by @duncanmcclean
- Replicator legibility improvements [#12278](https://github.com/statamic/cms/issues/12278) by @JayGeorge
- Combobox item separation [#12292](https://github.com/statamic/cms/issues/12292) by @JayGeorge
- Make collapsable sections buttery smooth [#12285](https://github.com/statamic/cms/issues/12285) by @JayGeorge
- Combobox - add a bit of horizontal padding, based on when they say "no options currently" available [eca16ffca](https://github.com/statamic/cms/commit/eca16ffca) by @JayGeorge
- Only render publish section headers when display is set or collapsible is enabled [#12274](https://github.com/statamic/cms/issues/12274) by @JayGeorge
- Add display text to fallback blueprint section [#12280](https://github.com/statamic/cms/issues/12280) by @jasonvarga
- Fix field filter combobox [#12273](https://github.com/statamic/cms/issues/12273) by @duncanmcclean
- Combobox hover contrast [#12287](https://github.com/statamic/cms/issues/12287) by @JayGeorge
- Bard - fix background and border-radius, including for dark mode [cfe217464](https://github.com/statamic/cms/commit/cfe217464) by @JayGeorge
- Cache flattened permissions [#12258](https://github.com/statamic/cms/issues/12258) by @duncanmcclean
- Hide search cancel button in combobox input [#12224](https://github.com/statamic/cms/issues/12224) by @duncanmcclean
- Fix the toast notification position from sometimes breaking [#12271](https://github.com/statamic/cms/issues/12271) by @JayGeorge
- Add a chevron to collapsible sections [#12260](https://github.com/statamic/cms/issues/12260) by @duncanmcclean
- Login custom logo width [#12262](https://github.com/statamic/cms/issues/12262) by @JayGeorge
- Avoid saving theme preference when unauthenticated [#12264](https://github.com/statamic/cms/issues/12264) by @duncanmcclean
- Prevent Live Preview panels from blending into the background [#12269](https://github.com/statamic/cms/issues/12269) by @JayGeorge
- Fix focal point editor [#12259](https://github.com/statamic/cms/issues/12259) by @duncanmcclean
- Tweak distance between field instructions and fields an itsy bitsy amount [9ff62636e](https://github.com/statamic/cms/commit/9ff62636e) by @JayGeorge
- Relationship selector tweaks [#12265](https://github.com/statamic/cms/issues/12265) by @duncanmcclean
- Fix border color in dark mode empty states [#12266](https://github.com/statamic/cms/issues/12266) by @duncanmcclean
- Fix listing translations [#12263](https://github.com/statamic/cms/issues/12263) by @duncanmcclean
- Fix date column in collection widget [#12267](https://github.com/statamic/cms/issues/12267) by @duncanmcclean
- Field type / text - change the way append/prepend are laid out so they're next to each other [4280afc1b](https://github.com/statamic/cms/commit/4280afc1b) by @duncanmcclean
- More UI tweaks [#12248](https://github.com/statamic/cms/issues/12248) by @jackmcdade
- Fix timezone modifier altering original value [#12218](https://github.com/statamic/cms/issues/12218) by @marcorieser
- Grid field type - remove text-gray class because it was affecting things like link buttons, making the button text light [a0874c72d](https://github.com/statamic/cms/commit/a0874c72d) by @JayGeorge
- Grid field type - fix some alignment issues [aaeb4020c](https://github.com/statamic/cms/commit/aaeb4020c) by @JayGeorge
- Grid field type - tidy CSS more [b4cffe8fd](https://github.com/statamic/cms/commit/b4cffe8fd) by @JayGeorge
- Add `resources/dist-package` to `.gitignore` [#12246](https://github.com/statamic/cms/issues/12246) by @duncanmcclean
- Grid field -- a couple of dark mode adjustments [824916a71](https://github.com/statamic/cms/commit/824916a71) by @JayGeorge
- Radio field - improve border legibility [16df2bb5f](https://github.com/statamic/cms/commit/16df2bb5f) by @JayGeorge
- Dictionary field - improve text legibility [842848f93](https://github.com/statamic/cms/commit/842848f93) by @JayGeorge
- Checkboxes - improve border legibility [6d2320e32](https://github.com/statamic/cms/commit/6d2320e32) by @JayGeorge
- Grid field -- improve legibility [ee23bb6e4](https://github.com/statamic/cms/commit/ee23bb6e4) by @JayGeorge
- Remove some container focus states [51b90435f](https://github.com/statamic/cms/commit/51b90435f) by @JayGeorge
- Add fluid publish fields to the top of the Edit Blueprint screen to help layout [a07251738](https://github.com/statamic/cms/commit/a07251738) by @JayGeorge
- Add a modifier class to fluid publish fields that prevents the fields from being fluid on smaller screens to help legibility [c04551e11](https://github.com/statamic/cms/commit/c04551e11) by @JayGeorge
- Minor tweak to UI accent color for code comments to make them more legible [3b7998674](https://github.com/statamic/cms/commit/3b7998674) by @JayGeorge
- Improve `code` presentation for field configuration [1e7ebce33](https://github.com/statamic/cms/commit/1e7ebce33) by @JayGeorge
- Improve code presentation for validation rule lists [4068d526c](https://github.com/statamic/cms/commit/4068d526c) by @JayGeorge
- Remove unnecessary margin from globals publish form [#12235](https://github.com/statamic/cms/issues/12235) by @duncanmcclean
- Date Fieldtype: Prevent dashed border showing in non-read-only state [#12237](https://github.com/statamic/cms/issues/12237) by @duncanmcclean
- Add `:dismissible="false"` to other modal in `SessionExpiry.vue` [#12231](https://github.com/statamic/cms/issues/12231) by @duncanmcclean
- Add/manipulate the UI accent color for code comments [9daa324bb](https://github.com/statamic/cms/commit/9daa324bb) by @JayGeorge
- Prevent session expiry modal from being dismissed [#12223](https://github.com/statamic/cms/issues/12223) by @duncanmcclean
- Clearer WCAG 2.2 Messaging [#12225](https://github.com/statamic/cms/issues/12225) by @
- Improve the gap between text and toggles so that long text (e.g. instructions) don't get too close to the toggle [deea7660e](https://github.com/statamic/cms/commit/deea7660e) by @JayGeorge
- Tweak the switch color values a shade so they're less intense [f89cbd0c0](https://github.com/statamic/cms/commit/f89cbd0c0) by @JayGeorge



## 6.0.0-alpha.4 (2025-08-28)

### What's new
- Configurable progress bar color [#12202](https://github.com/statamic/cms/issues/12202) by @jackmcdade
- UI accent color theme config [#12201](https://github.com/statamic/cms/issues/12201) by @jackmcdade

### What's fixed
- Fix spacer field from collapsing [#12211](https://github.com/statamic/cms/issues/12211) by @JayGeorge
- Lowercase Inter font directory [#12213](https://github.com/statamic/cms/issues/12213) by @jasonvarga
- Remove unnecessary whitespace in bard link toolbar [#12207](https://github.com/statamic/cms/issues/12207) by @duncanmcclean
- Make border colors more consistent [#12209](https://github.com/statamic/cms/issues/12209) by @JayGeorge
- Tidy Vite [#12204](https://github.com/statamic/cms/issues/12204) by @jasonvarga
- Reduce negative letter-spacing for the st-text-legibility legibility (e.g. Bard fields) based [d479c45](https://github.com/statamic/cms/commit/d479c45) by @JayGeorge
- Vite Tailwind Exclusions [#12200](https://github.com/statamic/cms/issues/12200) by @jasonvarga
- UI improvements & fixes [#12203](https://github.com/statamic/cms/issues/12203) by @jackmcdade
- Make panel background slightly darker to improve legibility [2413ae7](https://github.com/statamic/cms/commit/2413ae7) by @JayGeorge
- Fix dark content bg [#12198](https://github.com/statamic/cms/issues/12198) by @jackmcdade
- Switch (Toggle) accents [#12210](https://github.com/statamic/cms/issues/12210) by @jasonvarga
- Automatically run vite build watch [#12193](https://github.com/statamic/cms/issues/12193) by @jasonvarga



## 6.0.0-alpha.3 (2025-08-26)

### What's fixed
- Fix dist tar download error [#12188](https://github.com/statamic/cms/issues/12188) by @jasonvarga
- Fix modal open prop usage [#12187](https://github.com/statamic/cms/issues/12187) by @jasonvarga
- Global header should use chosen gray family [#12185](https://github.com/statamic/cms/issues/12185) by @jackmcdade
- Unlock laravel/framework [#12183](https://github.com/statamic/cms/issues/12183) by @jasonvarga



## 6.0.0-alpha.2 (2025-08-26)

### What's new
- CP Theme Config [#12170](https://github.com/statamic/cms/issues/12170) by @jackmcdade
- Add preference for dirty navigation confirmation [#12095](https://github.com/statamic/cms/issues/12095) by @jasonvarga
- Add more icons along with backwards compatibility [#12165](https://github.com/statamic/cms/issues/12165) by @jackmcdade

### What's fixed
- Lock laravel/framework temporarily [#12179](https://github.com/statamic/cms/issues/12179) by @jasonvarga
- Change marketplace link to open in new tab as per icon [#12180](https://github.com/statamic/cms/issues/12180) by @JayGeorge
- Marketplace link should be external [#12182](https://github.com/statamic/cms/issues/12182) by @JayGeorge
- Don't hard code `/cp` in command palette URL [#12178](https://github.com/statamic/cms/issues/12178) by @duncanmcclean
- Match the text color of Bard fields with markdown fields [#12177](https://github.com/statamic/cms/issues/12177) by @JayGeorge
- Bring back asset editor button labels [#12171](https://github.com/statamic/cms/issues/12171) by @jackmcdade
- Fix error when publishing localization [#12155](https://github.com/statamic/cms/issues/12155) by @duncanmcclean
- Fix custom labels on replicator's add set button [#12145](https://github.com/statamic/cms/issues/12145) by @duncanmcclean
- Fix error on listings when query parse  [#12161](https://github.com/statamic/cms/issues/12161) by @duncanmcclean
- Improve read-only/disabled state of Date Fieldtype [#12127](https://github.com/statamic/cms/issues/12127) by @duncanmcclean
- Combobox: Hide chevron icon unless there are options to pick from [#12126](https://github.com/statamic/cms/issues/12126) by @duncanmcclean
- Correctly translate instructions for a ui-field [#12124](https://github.com/statamic/cms/issues/12124) by @martyf
- Fix bard toolbar style regression [#12141](https://github.com/statamic/cms/issues/12141) by @o1y
- Fix set overflow [#12168](https://github.com/statamic/cms/issues/12168) by @jackmcdade
- Fix section overflow [#12166](https://github.com/statamic/cms/issues/12166) by @jackmcdade
- Entries fieldtype: ensure `site` parameter is passed to request [#12160](https://github.com/statamic/cms/issues/12160) by @duncanmcclean
- Fix infinite loop on collection index [#12101](https://github.com/statamic/cms/issues/12101) by @duncanmcclean
- Fix default published state of new nav items [#12159](https://github.com/statamic/cms/issues/12159) by @duncanmcclean
- Add version to `@statamic/cms` package [#12164](https://github.com/statamic/cms/issues/12164) by @duncanmcclean
- Fix badges in bard set handles [#12163](https://github.com/statamic/cms/issues/12163) by @duncanmcclean
- Fix revealer fieldtype's toggle mode [#12128](https://github.com/statamic/cms/issues/12128) by @duncanmcclean
- Fix badges in replicator set headers [#12148](https://github.com/statamic/cms/issues/12148) by @duncanmcclean
- Fix carbon deprecation warning [#12119](https://github.com/statamic/cms/issues/12119) by @jasonvarga
- Fix broken blueprint builder after validation error [#12152](https://github.com/statamic/cms/issues/12152) by @duncanmcclean
- Fix alignment of tab name & chevron in blueprint builder [#12146](https://github.com/statamic/cms/issues/12146) by @duncanmcclean
- Fix error when section is collapsible, but not collapsed by default [#12147](https://github.com/statamic/cms/issues/12147) by @duncanmcclean
- Configurable app shell colors [#12134](https://github.com/statamic/cms/issues/12134) by @jackmcdade
- Fix 2fa recovery codes dark mode [#12133](https://github.com/statamic/cms/issues/12133) by @jackmcdade
- Add nav hover contrast [#12132](https://github.com/statamic/cms/issues/12132) by @jackmcdade
- Fix array fieldtype UI [#12123](https://github.com/statamic/cms/issues/12123) by @jackmcdade
- Relax field configs so they max out at 50% width [#12122](https://github.com/statamic/cms/issues/12122) by @jackmcdade
- Fix bard floating toolbar [#12121](https://github.com/statamic/cms/issues/12121) by @jackmcdade
- Fix dist-package tar location [#12120](https://github.com/statamic/cms/issues/12120) by @jasonvarga
- Selecting an asset when `max_files: 1` should close the stack [#12112](https://github.com/statamic/cms/issues/12112) by @duncanmcclean
- Modal: Fix open state not being emitted to parent component [#12106](https://github.com/statamic/cms/issues/12106) by @duncanmcclean
- Fix "Create" button in relationship fieldtypes [#12113](https://github.com/statamic/cms/issues/12113) by @duncanmcclean
- Allow profile dropdown to grow. [#12118](https://github.com/statamic/cms/issues/12118) by @jackmcdade
- Fix site switcher line wrap. [#12117](https://github.com/statamic/cms/issues/12117) by @jackmcdade
- Make collection cards a little prettier [#12115](https://github.com/statamic/cms/issues/12115) by @jackmcdade
- Fix bard set tooltips [#12111](https://github.com/statamic/cms/issues/12111) by @jackmcdade
- Fix read-only toggles. [#12110](https://github.com/statamic/cms/issues/12110) by @jackmcdade
- Fix the List fieldtype by @jackmcdade
- The sidebar width should be just wide enough to accommodate badges without wrapping [#12102](https://github.com/statamic/cms/issues/12102) by @JayGeorge
- Fix the assets toolbar-padding [#12105](https://github.com/statamic/cms/issues/12105) by @JayGeorge
- Improve accessibility of red color [#12094](https://github.com/statamic/cms/issues/12094) by @JayGeorge
- Input only shows copy button if supported [#12100](https://github.com/statamic/cms/issues/12100) by @jasonvarga
- Fix destructive buttons [#12086](https://github.com/statamic/cms/issues/12086) by @JayGeorge
- Update Duplicate IDs page [#12084](https://github.com/statamic/cms/issues/12084) by @duncanmcclean
- Fix duplicate mobile nav toggles [#12088](https://github.com/statamic/cms/issues/12088) by @duncanmcclean
- Fix missing logo on auth pages [#12087](https://github.com/statamic/cms/issues/12087) by @duncanmcclean
- Prevent combobox input from being autofilled [#12081](https://github.com/statamic/cms/issues/12081) by @duncanmcclean
- Fix Marketplace link on Addons page [#12064](https://github.com/statamic/cms/issues/12064) by @duncanmcclean



## 6.0.0-alpha.1 (2025-08-21)

### What's new
- Redesigned Control Panel
- UI Component library
- Vue 3 [#11339](https://github.com/statamic/cms/pull/11339)
- Command Palette [#11699](https://github.com/statamic/cms/pull/11699)
- Elevated Sessions [#11688](https://github.com/statamic/cms/pull/11688)
- Two Factor Authentication [#11664](https://github.com/statamic/cms/pull/11664)
- Antlers Component Tag syntax [#11799](https://github.com/statamic/cms/pull/11799)
- Addon settings [#11929](https://github.com/statamic/cms/pull/11929)
- Tiptap 3 [#12030](https://github.com/statamic/cms/pull/12030)
- Glide 3 [#11626](https://github.com/statamic/cms/pull/11626)
- Video thumbnails [#11841](https://github.com/statamic/cms/pull/11841)
- Enhanced Asset Browser [#11807](https://github.com/statamic/cms/pull/11807)
- Recursive form:fields tag, group field support, and misc form improvements [#10976](https://github.com/statamic/cms/pull/10976) 

### What's fixed
- Better Timezone support [#11409](https://github.com/statamic/cms/pull/11409)
- Better Date formatting [#11566](https://github.com/statamic/cms/pull/11566)
- Globals content is separate from the config [#11585](https://github.com/statamic/cms/pull/11585)
- Blueprint routing improved to fix nav and breadcrumbs [#11980](https://github.com/statamic/cms/pull/11980)
- Super user authorization check now only applies to Statamic permissions [#11516](https://github.com/statamic/cms/pull/11516)
- Fix ensure field has config on blueprints [#11898](https://github.com/statamic/cms/pull/11898) 
- `logged_in` variable now uses guard from users.php config [#11666](https://github.com/statamic/cms/pull/11666)
- Dropped Carbon 2 support [#11500](https://github.com/statamic/cms/pull/11500)
- Dropped Laravel 10 and PHP 8.1 support [#11440](https://github.com/statamic/cms/pull/11440)
- Dropped underscore in favor of lodash [#11529](https://github.com/statamic/cms/pull/11529) 
- Dropped fuse.js in favor of fuzzysort  [#11713](https://github.com/statamic/cms/pull/11713) 
- Dropped moment.js in favor of native JS date formatting [#11573](https://github.com/statamic/cms/pull/11573)
- Dropped “parent” field from entries publish sidebar [#11506](https://github.com/statamic/cms/pull/11506)
- Dropped Vuex for Pinia [#11446](https://github.com/statamic/cms/pull/11446)

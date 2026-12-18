import { o as usePage } from "./index.esm-zXhDIKCv.js";
import "./vue.esm-bundler-DFCUl5ut.js";
// resources/js/composables/page-props.js
function useStatamicPageProps() {
	const page = usePage();
	return new Proxy({}, { get(target, prop) {
		return page.props._statamic?.[prop];
	} });
}
export { useStatamicPageProps as t };

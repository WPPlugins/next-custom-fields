/*!
 * Readable (non-minified) copy of next-custom-fields-escaped-html-notice.min.js, generated with Prettier.
 * Built from the original plugin release this one is based on (GPLv2 or later), renamed to the nextcf prefix. See docs/developers.md.
 * Loaded instead of the minified file when SCRIPT_DEBUG is true.
 */
(() => {
	var e;
	(e = jQuery)(".next-custom-fields-escaped-html-notice").on(
		"click",
		".next-custom-fields-show-more-details",
		function (t) {
			t.preventDefault();
			const c = e(t.target),
				a = c.closest(".next-custom-fields-escaped-html-notice").find(".next-custom-fields-error-details");
			a.is(":hidden")
				? (a.slideDown(100), c.text(nextcf_escaped_html_notice.hide_details))
				: (a.slideUp(100), c.text(nextcf_escaped_html_notice.show_details));
		},
	);
})();

/*!
 * Readable (non-minified) copy of next-custom-fields-internal-post-type.min.js, generated with Prettier.
 * Built from the original plugin release this one is based on (GPLv2 or later), renamed to the nextcf prefix. See docs/developers.md.
 * Loaded instead of the minified file when SCRIPT_DEBUG is true.
 */
(() => {
	var e = {
			237: () => {
				var e;
				(e = jQuery),
					new nextcf.Model({
						id: "internalPostTypeSettingsManager",
						wait: "ready",
						events: {
							"blur .nextcf_slugify_to_key": "onChangeSlugify",
							"blur .nextcf_singular_label": "onChangeSingularLabel",
							"blur .nextcf_plural_label": "onChangePluralLabel",
							"change .nextcf_hierarchical_switch": "onChangeHierarchical",
							"click .next-custom-fields-regenerate-labels": "onClickRegenerateLabels",
							"click .next-custom-fields-clear-labels": "onClickClearLabels",
							"change .rewrite_slug_field": "onChangeURLSlug",
							"keyup .rewrite_slug_field": "onChangeURLSlug",
						},
						onChangeSlugify: function (t, a) {
							const n = a.val(),
								l = e(".nextcf_slugified_key");
							if ("" == l.val().trim()) {
								let e = nextcf.strSanitize(n.trim()).replaceAll("_", "-");
								e = nextcf.applyFilters("generate_internal_post_type_name", e, this);
								let t = 0;
								"taxonomy" === nextcf.get("screen") ? (t = 32) : "post_type" === nextcf.get("screen") && (t = 20),
									t && (e = e.substring(0, t)),
									l.val(e);
							}
						},
						initialize: function () {
							if (!["taxonomy", "post_type"].includes(nextcf.get("screen"))) return;
							const t = function (t) {
								if (void 0 === t.element) return t;
								const a = e(t.element.parentElement),
									n = e('<span class="next-custom-fields-selection"></span>');
								n.html(nextcf.strEscape(t.element.innerHTML));
								let l = !1;
								return (
									(a.filter(
										".next-custom-fields-taxonomy-manage_terms, .next-custom-fields-taxonomy-edit_terms, .next-custom-fields-taxonomy-delete_terms",
									).length &&
										"manage_categories" === t.id) ||
									(a.filter(".next-custom-fields-taxonomy-assign_terms").length && "edit_posts" === t.id)
										? (l = !0)
										: ("taxonomy_key" !== t.id && "post_type_key" !== t.id && "default" !== t.id) || (l = !0),
									l &&
										n.append(
											'<span class="next-custom-fields-select2-default-pill">' + nextcf.__("Default") + "</span>",
										),
									n.data("element", t.element),
									n
								);
							};
							nextcf.newSelect2(e("select.query_var"), { field: !1, templateSelection: t, templateResult: t }),
								nextcf.newSelect2(e("select.next-custom-fields-taxonomy-manage_terms"), {
									field: !1,
									templateSelection: t,
									templateResult: t,
								}),
								nextcf.newSelect2(e("select.next-custom-fields-taxonomy-edit_terms"), {
									field: !1,
									templateSelection: t,
									templateResult: t,
								}),
								nextcf.newSelect2(e("select.next-custom-fields-taxonomy-delete_terms"), {
									field: !1,
									templateSelection: t,
									templateResult: t,
								}),
								nextcf.newSelect2(e("select.next-custom-fields-taxonomy-assign_terms"), {
									field: !1,
									templateSelection: t,
									templateResult: t,
								}),
								nextcf.newSelect2(e("select.meta_box"), { field: !1, templateSelection: t, templateResult: t });
							const a = nextcf.newSelect2(e("select.permalink_rewrite"), {
								field: !1,
								templateSelection: t,
								templateResult: t,
							});
							e(".rewrite_slug_field").trigger("change"),
								a.on("change", function (t) {
									e(".rewrite_slug_field").trigger("change");
								});
						},
						onChangeURLSlug: function (t, a) {
							const n = e("div.next-custom-fields-field.next-custom-fields-field-permalink-rewrite"),
								l = n.find("select").find("option:selected").val(),
								i = n.data(l + "_instructions"),
								c = n.data("site_url"),
								s = n.find("p.description").first();
							if ("taxonomy_key" === l || "post_type_key" === l) var o = e(".nextcf_slugified_key").val().trim();
							else o = a.val().trim();
							o.length || (o = "{slug}"),
								s.html(
									e("<span>" + i + "</span>")
										.text()
										.replace("{slug}", "<strong>" + e("<span>" + c + "/" + o + "</span>").text() + "</strong>"),
								);
						},
						onChangeSingularLabel: function (e, t) {
							const a = t.val();
							this.updateLabels(a, "singular", !1);
						},
						onChangePluralLabel: function (e, t) {
							const a = t.val();
							this.updateLabels(a, "plural", !1);
						},
						onChangeHierarchical: function (t, a) {
							const n = a.is(":checked");
							if ("taxonomy" === nextcf.get("screen")) {
								let t = e(".next-custom-fields-field-meta-box").data("tags_meta_box");
								n && (t = e(".next-custom-fields-field-meta-box").data("categories_meta_box")),
									e("#nextcf_taxonomy-meta_box").find("option:first").text(t).trigger("change");
							}
							this.updatePlaceholders(n);
						},
						onClickRegenerateLabels: function (t, a) {
							this.updateLabels(e(".nextcf_singular_label").val(), "singular", !0),
								this.updateLabels(e(".nextcf_plural_label").val(), "plural", !0);
						},
						onClickClearLabels: function (e, t) {
							this.clearLabels();
						},
						updateLabels(t, a, n) {
							e('[data-label][data-replace="' + a + '"').each((a, l) => {
								var i = e(l).find('input[type="text"]').first();
								(n || "" == i.val()) &&
									"" != t &&
									i.val(
										"lower" === e(l).data("transform")
											? e(l).data("label").replace("%s", t.toLowerCase())
											: e(l).data("label").replace("%s", t),
									);
							});
						},
						clearLabels() {
							e("[data-label]").each((t, a) => {
								e(a).find('input[type="text"]').first().val("");
							});
						},
						updatePlaceholders(t) {
							if ("post_type" == nextcf.get("screen")) {
								var a = nextcf.__("Post"),
									n = nextcf.__("Posts");
								t && ((a = nextcf.__("Page")), (n = nextcf.__("Pages")));
							} else
								(a = nextcf.__("Tag")),
									(n = nextcf.__("Tags")),
									t && ((a = nextcf.__("Category")), (n = nextcf.__("Categories")));
							e("[data-label]").each((t, l) => {
								var i = "plural" === e(l).data("replace") ? n : a;
								"lower" === e(l).data("transform") && (i = i.toLowerCase()),
									e(l).find('input[type="text"]').first().attr("placeholder", e(l).data("label").replace("%s", i));
							});
						},
					}),
					new nextcf.Model({
						id: "advancedSettingsMetaboxManager",
						wait: "load",
						events: {
							"change .next-custom-fields-advanced-settings-toggle": "onToggleNextCFAdvancedSettings",
							"change #screen-options-wrap #next-custom-fields-advanced-settings-hide":
								"onToggleScreenOptionsAdvancedSettings",
						},
						initialize: function () {
							(this.$screenOptionsToggle = e("#screen-options-wrap #next-custom-fields-advanced-settings-hide:first")),
								(this.$NextCFAdvancedToggle = e(".next-custom-fields-advanced-settings-toggle:first")),
								this.render();
						},
						isNextCFAdvancedSettingsChecked: function () {
							return !!this.$NextCFAdvancedToggle.length && this.$NextCFAdvancedToggle.prop("checked");
						},
						isScreenOptionsAdvancedSettingsChecked: function () {
							return !!this.$screenOptionsToggle.length && this.$screenOptionsToggle.prop("checked");
						},
						onToggleScreenOptionsAdvancedSettings: function () {
							this.isScreenOptionsAdvancedSettingsChecked()
								? this.isNextCFAdvancedSettingsChecked() || this.$NextCFAdvancedToggle.trigger("click")
								: this.isNextCFAdvancedSettingsChecked() && this.$NextCFAdvancedToggle.trigger("click");
						},
						onToggleNextCFAdvancedSettings: function () {
							this.isNextCFAdvancedSettingsChecked()
								? this.isScreenOptionsAdvancedSettingsChecked() || this.$screenOptionsToggle.trigger("click")
								: this.isScreenOptionsAdvancedSettingsChecked() && this.$screenOptionsToggle.trigger("click");
						},
						render: function () {
							this.onToggleNextCFAdvancedSettings();
						},
					}),
					new nextcf.Model({
						id: "linkFieldGroupsManager",
						events: { "click .next-custom-fields-link-field-groups": "linkFieldGroups" },
						linkFieldGroups: function () {
							let t = !1;
							const a = function (a) {
									a.preventDefault();
									const l = t.$("select"),
										i = l.val();
									i.length
										? (nextcf.startButtonLoading(t.$(".button")),
											e.ajax({
												url: nextcf.get("ajaxurl"),
												data: nextcf.prepareForAjax({ action: "nextcf/link_field_groups", field_groups: i }),
												type: "post",
												dataType: "json",
												success: n,
											}))
										: l.trigger("focus");
								},
								n = function (e) {
									t.content(e.data.content),
										wp.a11y &&
											wp.a11y.speak &&
											nextcf.__ &&
											wp.a11y.speak(nextcf.__("Field groups linked successfully."), "polite"),
										t.$("button.next-custom-fields-close-popup").trigger("focus");
								};
							e.ajax({
								url: nextcf.get("ajaxurl"),
								data: nextcf.prepareForAjax({ action: "nextcf/link_field_groups" }),
								type: "post",
								dataType: "json",
								success: function (e) {
									(t = nextcf.newPopup({ title: e.data.title, content: e.data.content, width: "600px" })),
										t.$el.addClass("next-custom-fields-link-field-groups-popup"),
										t.on("submit", "form", a);
								},
							});
						},
					});
			},
		},
		t = {};
	function a(n) {
		var l = t[n];
		if (void 0 !== l) return l.exports;
		var i = (t[n] = { exports: {} });
		return e[n](i, i.exports, a), i.exports;
	}
	(a.n = (e) => {
		var t = e && e.__esModule ? () => e.default : () => e;
		return a.d(t, { a: t }), t;
	}),
		(a.d = (e, t) => {
			for (var n in t) a.o(t, n) && !a.o(e, n) && Object.defineProperty(e, n, { enumerable: !0, get: t[n] });
		}),
		(a.o = (e, t) => Object.prototype.hasOwnProperty.call(e, t)),
		(() => {
			"use strict";
			a(237);
		})();
})();

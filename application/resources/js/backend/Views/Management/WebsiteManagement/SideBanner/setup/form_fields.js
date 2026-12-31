/**
 * Next to the category blocks of the home page and under the filters of the shop page.
 */

export default [
	{
		name: "title",
		label: "Text on the picture (optional)",
		type: "text",
		class: "col-md-6",
		value: "",
		is_visible: true,
	},
	{
		name: "banner_link",
		label: "Opens",
		type: "link",
		class: "col-md-6",
		value: "",
		is_visible: true,
	},
	{
		name: "button_title",
		label: "Button text (optional)",
		type: "text",
		placeholder: "e.g. Shop now",
		class: "col-md-6",
		value: "",
		is_visible: true,
	},
	{
		name: "banner_img",
		label: "Picture (600 × 800, upright)",
		type: "file",
		multiple: false,
		accept: "image/*",
		class: "col-md-6",
		value: "",
		is_visible: true,
	},
];

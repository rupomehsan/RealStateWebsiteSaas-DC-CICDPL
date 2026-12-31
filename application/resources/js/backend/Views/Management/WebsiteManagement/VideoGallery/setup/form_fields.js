/**
 * Shown on /page/videos. A YouTube link, its embed code or an .mp4 address.
 */

export default [
	{
		name: "title",
		label: "Title",
		type: "text",
		class: "col-md-6",
		value: "",
		is_visible: true,
	},
	{
		name: "source",
		label: "Video link",
		type: "text",
		placeholder: "https://www.youtube.com/watch?v=…",
		class: "col-md-6",
		value: "",
		is_visible: true,
	},
];

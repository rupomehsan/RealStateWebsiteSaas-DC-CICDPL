export default [
	// ── Always visible ──────────────────────────────────────────────
	{
		name: "type",
		label: "Hero Type",
		type: "select",
		value: "image",
		data_list: [
			{ label: "🖼  Image", value: "image" },
			{ label: "▶  Video (YouTube)", value: "video" },
		],
		is_visible: true,
		show_for: null,
		not_in: "pro",      // the Professional home page is a slider of pictures
		class: "col-md-12",
	},

	// ── Image-only fields ────────────────────────────────────────────
	{
		name: "heading",
		label: "Heading",
		type: "text",
		placeholder: "e.g. গরম গরম খাবার",
		value: "",
		is_visible: true,
		show_for: "image",
		class: "col-md-6",
	},
	{
		name: "subheading",
		label: "Sub-heading",
		type: "text",
		placeholder: "e.g. দোরগোড়ায় পৌঁছে দিই!",
		value: "",
		is_visible: true,
		show_for: "image",
		class: "col-md-6",
	},
	// The slide's button: only the Professional home page shows it
	{
		name: "button_text",
		label: "Button text",
		type: "text",
		placeholder: "e.g. Shop now",
		value: "",
		is_visible: true,
		show_for: "image",
		only: "pro",
		class: "col-md-6",
	},
	{
		name: "button_link",
		label: "Button opens",
		type: "link",
		value: "",
		is_visible: true,
		show_for: "image",
		only: "pro",
		class: "col-md-6",
	},
	{
		name: "background_image",
		label: "Background Image",
		pro_label: "Picture (best size: 1920 × 650)",
		type: "file",
		multiple: false,
		accept: "image/*",
		value: "",
		is_visible: true,
		show_for: "image",
		class: "col-md-6",
	},
	{
		name: "description",
		label: "Description / Badges (one item per line after the first line)",
		pro_label: "Description",
		type: "textarea",
		rows: 4,
		value: "",
		is_visible: true,
		show_for: "image",
		class: "col-md-12",
	},

	// ── Video-only fields ────────────────────────────────────────────
	{
		name: "video_url",
		label: "YouTube Video URL",
		type: "url",
		placeholder: "https://www.youtube.com/watch?v=XXXXXXXXX",
		value: "",
		is_visible: false,   // hidden until Video is selected
		show_for: "video",
		class: "col-md-12",
	},
];

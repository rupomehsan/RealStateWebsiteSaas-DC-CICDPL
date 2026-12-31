/**
 * Order of the boxes in every form: ordinary boxes first (as written in form_fields), then pictures and files,
 * and the text editors always at the very bottom. In templates: v-for="… in $form_order(form_fields)".
 */
const rank = (field) => (["textarea", "editor"].includes(field.type) ? 2 : field.type === "file" ? 1 : 0);

export const is_late = (field) => rank(field) > 0;

/** The pictures start on a new line, side by side, not next to the last ordinary box */
const NEW_LINE = { name: "_new_line", label: "", type: "break", class: "w-100" };

export const form_order = (fields) => {
  const [plain, files, editors] = [0, 1, 2].map((place) => (fields || []).filter((field) => rank(field) === place));
  return [...plain, ...(plain.length && files.length ? [NEW_LINE] : []), ...files, ...editors];
};

import axios from "axios";
import { reactive } from "vue";

/** Module address => names of the boxes that must be filled in (App\Support\RequiredFields); asked once per visit */
export const required_fields = reactive({});

let asked = null;
export const load_required_fields = () =>
  (asked ??= axios
    .get("required-fields")
    .then((answer) => Object.assign(required_fields, answer.data.data))
    .catch(() => (asked = null)));

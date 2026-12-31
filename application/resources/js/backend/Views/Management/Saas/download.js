import axios from "axios";

/** Fetch a file of the website and hand it to the browser; true when it worked */
export async function download(path, end) {
  try {
    const { data } = await axios.get(path, { responseType: "blob", noCache: true });
    const link = document.createElement("a");
    link.href = URL.createObjectURL(data);
    link.download = `${location.hostname.split(".")[0]}-${new Date().toLocaleDateString("en-CA")}-${end}`;
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 60000);
    return true;
  } catch (error) {
    const say = { 404: "There are no pictures of this kind yet.", 429: "Too many downloads in a short time. Please wait a few minutes." };
    window.s_alert(say[error.response?.status] || "Something went wrong. Please try again.", "error");
    return false;
  }
}
export const size = (bytes) => (bytes >= 1048576 ? `${(bytes / 1048576).toFixed(1)} MB` : `${Math.max(bytes ? 1 : 0, Math.round(bytes / 1024))} KB`);

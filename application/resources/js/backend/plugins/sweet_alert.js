import Swal from 'sweetalert2';
const Toast = Swal.mixin({
    toast: true,
    position: "top-end",
    showConfirmButton: false,
    timer: 2000,
    timerProgressBar: true,
    didOpen: (toast) => {
        toast.addEventListener("mouseenter", Swal.stopTimer);
        toast.addEventListener("mouseleave", Swal.resumeTimer);
    },
});
window.s_alert = (title = "success", icon = "success") => {
    Toast.fire({
        icon,
        title,
    });
};
/** A notification that stays a little longer and opens something when clicked. Text only, never HTML. */
window.s_notice = (title, text, onClick) => {
    Toast.fire({
        icon: "info",
        titleText: title,
        text,
        timer: 8000,
        didOpen: (toast) => {
            toast.style.cursor = "pointer";
            toast.addEventListener("click", () => {
                Swal.close();
                onClick?.();
            });
        },
    });
};
window.s_confirm = async (
    title = "Are you sure?",
    confirmButtonText = "Yes, do it!",
    icon = "warning"
) => {
    // Button colours come from the admin theme (resources/css/admin/vendors.css).
    let result = await Swal.fire({
        title,
        text: "",
        icon,
        showCancelButton: true,
        reverseButtons: true,
        confirmButtonText,
    });
    return result.isConfirmed ? true : false;
};

window.s_warning = async (title) => {
    let result = Swal.fire({
        icon: "error",
        title: "Error",
        html: `<h5 class='text-danger'>${title}</h5>`,
    });
    return result;
};

window.s_error = async (title) => {
    let result = Swal.fire({
        icon: "error",
        title: "Error",
        html: `<h5 class='text-danger'>${title}</h5>`,
    });
    return result;
};

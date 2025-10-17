import Swal from "sweetalert2";

document.addEventListener("DOMContentLoaded", () => {
    document.querySelectorAll(".confirm-action").forEach((button) => {
        button.addEventListener("click", function (e) {
            e.preventDefault();
            const form = this.closest("form");
            const actionType = this.dataset.action || "delete";
            const customTitle = this.dataset.title;
            const customText = this.dataset.text;

            let title = customTitle || "Are you sure?";
            let text = customText || "This action cannot be undone!";
            let icon = "warning";
            let confirmText = "Yes, proceed!";

            if (actionType === "delete") {
                icon = "error";
                confirmText = "Yes, delete it!";
            } else if (actionType === "update") {
                icon = "question";
                confirmText = "Yes, update!";
            } else if (actionType === "toggle") {
                icon = "info";
                confirmText = "Yes, confirm!";
            }

            Swal.fire({
                title,
                text,
                icon,
                showCancelButton: true,
                confirmButtonColor: "#d33",
                cancelButtonColor: "#6c757d",
                confirmButtonText: confirmText,
                cancelButtonText: "Cancel",
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });
});

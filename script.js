document.querySelectorAll(".delete-form").forEach(function(form) {

    form.addEventListener("submit", function(event) {

        if (!confirm("Delete this book and its exchange requests?")) {
            event.preventDefault();
        }

    });

});
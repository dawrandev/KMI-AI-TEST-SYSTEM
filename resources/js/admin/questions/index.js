window.selectSubject = function (subjectId) {
    const langId = $("#languageFilterMain").val();
    window.location.href = `${window.routes.index}?subject_id=${subjectId}&language_id=${langId}`;
};

$(document).ready(function () {
    $(".js-select2").select2({ width: "100%" });

    if (window.pageData.showSubjects) {
        // Subject list page
        $("#languageFilterMain").on("change", function () {
            const langId = $(this).val();
            loadSubjects(langId);
        });

        function loadSubjects(langId) {
            $("#subjectsContainer").html(
                '<div class="col-12 text-center py-5"><div class="spinner-border text-primary"></div></div>'
            );
            $.get(`${window.routes.subjectsByLang}/${langId}`)
                .done(function (subjects) {
                    let html = "";
                    subjects.forEach((subject) => {
                        const name = subject.translations[0]?.name ?? "No name";
                        const count = subject.questions_count ?? 0;
                        html += `
                            <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                                <div class="card subject-card h-100" onclick="selectSubject(${subject.id})">
                                    <div class="card-body text-center d-flex flex-column justify-content-center">
                                        <div class="subject-icon mb-3">
                                            <i class="icofont icofont-book"></i>
                                        </div>
                                        <h5 class="card-title mb-2">${name}</h5>
                                        <div class="questions-count">${count} questions</div>
                                    </div>
                                </div>
                            </div>`;
                    });

                    if (subjects.length === 0) {
                        html = `
                            <div class="col-12 text-center py-5">
                                <i class="icofont icofont-book text-muted" style="font-size: 4rem;"></i>
                                <h5 class="text-muted">No subjects found</h5>
                            </div>`;
                    }

                    $("#subjectsContainer").html(html);
                })
                .fail(function () {
                    $("#subjectsContainer").html(
                        '<div class="col-12"><div class="alert alert-danger">Error loading subjects</div></div>'
                    );
                });
        }
    } else {
        // Question list page
        const subjectId = window.pageData.subjectId;
        const initialLangId = window.pageData.languageId;

        if (subjectId) loadTopics(subjectId, initialLangId);

        $("#languageFilter").on("change", function () {
            const langId = $(this).val();
            loadTopics(subjectId, langId);
        });

        function loadTopics(subjectId, langId) {
            $("#topicFilter")
                .prop("disabled", true)
                .html('<option value="">Loading...</option>');
            $.get(window.routes.topicsBySubjectLang, {
                subject: subjectId,
                language: langId,
            })
                .done(function (data) {
                    $("#topicFilter")
                        .prop("disabled", false)
                        .html('<option value="">All Topics</option>');
                    data.forEach((topic) => {
                        const name = topic.translations[0]?.name ?? "No name";
                        $("#topicFilter").append(
                            `<option value="${topic.id}">${name}</option>`
                        );
                    });
                })
                .fail(function () {
                    $("#topicFilter")
                        .prop("disabled", false)
                        .html('<option value="">All Topics</option>');
                    alert(window.translations.errorLoading);
                });
        }

        $("#applyFilters").on("click", function () {
            const params = new URLSearchParams();
            const langId = $("#languageFilter").val();
            const topicId = $("#topicFilter").val();
            const search = $("#searchInput").val();

            if (langId) params.append("language_id", langId);
            if (subjectId) params.append("subject_id", subjectId);
            if (topicId) params.append("topic_id", topicId);
            if (search) params.append("search", search);

            window.location.href = `${
                window.routes.index
            }?${params.toString()}`;
        });

        // Live search
        let searchTimeout;
        $("#searchInput").on("keyup", function (e) {
            if (e.which === 13) return;
            clearTimeout(searchTimeout);

            const search = $(this).val();
            if (search.length >= 3 || search.length === 0) {
                searchTimeout = setTimeout(() => {
                    const params = {
                        search: search,
                        language_id: $("#languageFilter").val(),
                        subject_id: subjectId,
                        topic_id: $("#topicFilter").val(),
                    };

                    $("#questionsContainer").html(`
                        <div class="text-center py-5">
                            <div class="spinner-border text-primary" role="status"></div>
                            <p class="mt-2 text-muted">Searching...</p>
                        </div>`);

                    $.ajax({
                        url: window.routes.index,
                        type: "GET",
                        data: params,
                        dataType: "html",
                        success: function (response) {
                            $("#questionsContainer").html(response);
                            if (window.MathJax) MathJax.typesetPromise();
                        },
                        error: function () {
                            $("#questionsContainer").html(
                                '<div class="alert alert-danger">Error loading questions</div>'
                            );
                        },
                    });
                }, 500);
            }
        });
    }

    $("#backToSubjects").on("click", function () {
        window.location.href = window.routes.index;
    });

    $(document).on("click", ".view-question-btn", function () {
        const questionId = $(this).data("question-id");
        const languageId = $(this).data("language-id");
        $("#questionModal").modal("show");
        $("#questionModalBody").html(`
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status"></div>
            </div>`);

        $.get(window.routes.show.replace(":id", questionId), {
            language_id: languageId,
        })
            .done(function (response) {
                if (response.success) displayQuestionDetails(response.data);
                else
                    $("#questionModalBody").html(
                        `<div class="alert alert-danger">${window.translations.errorLoadingDetails}</div>`
                    );
            })
            .fail(function () {
                $("#questionModalBody").html(
                    `<div class="alert alert-danger">${window.translations.errorLoadingDetails}</div>`
                );
            });
    });

    function displayQuestionDetails(question) {
        let html = `
            <div class="mb-4">
                <h6 class="text-primary mb-3"><i class="icofont icofont-question-circle me-2"></i>${
                    window.translations.question
                }</h6>
                <div class="p-3 bg-light rounded"><p class="mb-0 fs-6 text-dark fw-semibold">${
                    question.text ?? "No text available"
                }</p></div>
            </div>`;
        if (question.answers?.length > 0) {
            html += `<div><h6 class="text-success mb-3"><i class="icofont icofont-ui-check me-2"></i></h6>`;

                const isCorrect = answer.is_correct;
                html += `
                    <div class="answer-item mb-3 p-3 rounded ${
                        isCorrect
                            ? "correct bg-success bg-opacity-25 border-success"
                            : "incorrect bg-light border-secondary"
                    }" style="border: 1px solid;">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge ${
                                isCorrect ? "bg-success" : "bg-secondary"
                            }">${String.fromCharCode(65 + index)}</span>
                            ${
                                isCorrect
                                    ? '<i class="icofont icofont-check-circled text-success fs-5"></i>'
                                    : ""
                            }
                        </div>
                        <p class="mb-0 text-dark">${
                            answer.text ?? "No text available"
                        }</p>
                    </div>`;
            });
            html += "</div>";
        }
        $("#questionModalBody").html(html);
        if (window.MathJax) MathJax.typesetPromise();
    }

    $(document).on("click", ".delete-btn", function () {
        const questionId = $(this).data("question-id");
        if (confirm(window.translations.deleteConfirmText)) {
            $.ajax({
                url: `${window.routes.destroy}/${questionId}`,
                method: "DELETE",
                headers: {
                    "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr(
                        "content"
                    ),
                },
                success: function () {
                    location.reload();
                },
                error: function () {
                    alert(window.translations.deleteError);
                },
            });
        }
    });
});

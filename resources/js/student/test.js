document.addEventListener("DOMContentLoaded", function () {
    console.log("=== TEST.JS STARTED ===");

    const questions = window.questions || [];
    const testData = window.testData || {};

    console.log("Questions loaded:", questions.length);
    console.log("Test Data:", testData);

    const defaultTranslations = {
        timeUpTitle: "Vaqt tugadi!",
        timeUpText: "Test avtomatik yakunlanmoqda...",
        warningTitle: "Ogohlantirish!",
        selectAnswer: "Iltimos javob tanlang!",
        enterSequence: "Iltimos ketma-ketlik kiriting!",
        enterMatching: "Iltimos barcha juftliklarni tanlang!",
        invalidSequence:
            "Noto'g'ri ketma-ketlik! 1 dan N gacha bo'lgan raqamlarni takrorlanmay kiriting.",
        errorTitle: "Xato!",
        errorOccurred: "Xatolik yuz berdi",
        serverError: "Serverga ulanib bo'lmadi",
        finishTitle: "Testni yakunlash",
        finishText: "Testni yakunlamoqchimisiz?",
        yesFinish: "Ha, yakunlash",
        cancel: "Bekor qilish",
        testFinished: "Test yakunlandi!",
        answeredQuestions: "Javob berilgan savollar",
        correctAnswers: "To'g'ri javoblar",
        score: "Ball",
        timeUsed: "Sarflangan vaqt",
        logout: "Chiqish",
        cannotSelectAll: "Barcha variantlarni tanlab bo'lmaydi!",
    };

    const translations = window.translations || defaultTranslations;

    function t(key) {
        if (
            window.translations &&
            typeof window.translations[key] !== "undefined"
        ) {
            return window.translations[key];
        }
        if (translations && typeof translations[key] !== "undefined") {
            return translations[key];
        }
        return defaultTranslations[key] || key;
    }

    let currentQuestionId = questions.length > 0 ? questions[0].id : 0;
    let currentQuestionIndex = 0;
    let selectedAnswers = {}; // ✅ Now stores array of selected answer IDs
    let matchingAnswers = {};
    let sequenceAnswers = {};
    let completedQuestions = 0;
    let answeredQuestions = new Set();

    let totalTimeInSeconds = Math.floor(testData.timeLimit || 600);
    if (!totalTimeInSeconds || totalTimeInSeconds <= 0) {
        totalTimeInSeconds = 600;
    }
    let remainingTime = totalTimeInSeconds;
    let timerInterval;
    let isTimerActive = true;
    let testFinished = false;

    console.log("Total time in seconds:", totalTimeInSeconds);

    function startTimer() {
        const timerDisplay = document.getElementById("timerDisplay");
        const progressCircle = document.getElementById("progressCircle");
        if (!timerDisplay) {
            console.warn("timerDisplay not found");
            return;
        }

        let circumference = 0;
        if (progressCircle) {
            circumference = 2 * Math.PI * 35;
            progressCircle.style.strokeDasharray = `${circumference} ${circumference}`;
            progressCircle.style.strokeDashoffset = 0;
            progressCircle.style.transition = "stroke-dashoffset 1s linear";
        }

        timerDisplay.textContent = formatTime(remainingTime);

        timerInterval = setInterval(function () {
            if (!isTimerActive || testFinished) return;

            remainingTime--;

            if (remainingTime < 0) {
                remainingTime = 0;
            }

            timerDisplay.textContent = formatTime(remainingTime);

            if (progressCircle && circumference > 0) {
                const progress =
                    (totalTimeInSeconds - remainingTime) / totalTimeInSeconds;
                const offset = circumference * progress;
                progressCircle.style.strokeDashoffset = offset;

                if (remainingTime <= 300) {
                    progressCircle.style.stroke = "#ef4444";
                    timerDisplay.style.color = "#ef4444";
                } else if (remainingTime <= 600) {
                    progressCircle.style.stroke = "#f59e0b";
                    timerDisplay.style.color = "#f59e0b";
                }
            }

            if (remainingTime <= 0) {
                clearInterval(timerInterval);
                timeUp();
            }
        }, 1000);
    }

    function formatTime(time) {
        const minutes = Math.floor(time / 60);
        let seconds = time % 60;
        if (seconds < 10) seconds = "0" + seconds;
        return `${minutes}:${seconds}`;
    }

    function timeUp() {
        if (testFinished) return;
        isTimerActive = false;
        testFinished = true;

        document.querySelectorAll(".variant-card").forEach((card) => {
            card.style.pointerEvents = "none";
            card.classList.add("disabled");
        });

        document.querySelectorAll(".matching-select").forEach((select) => {
            select.disabled = true;
        });

        document.querySelectorAll(".sequence-input").forEach((input) => {
            input.disabled = true;
        });

        document
            .querySelectorAll(".submit-btn")
            .forEach((btn) => (btn.disabled = true));

        Swal.fire({
            title: t("timeUpTitle"),
            text: t("timeUpText"),
            icon: "warning",
            timer: 2000,
            timerProgressBar: true,
            showConfirmButton: false,
            allowOutsideClick: false,
        }).then(() => finishTest(true));
    }

    function setupNavigationButtons() {
        console.log("Setting up navigation buttons...");

        const navButtons = document.querySelectorAll(".nav-btn");
        console.log("Found nav buttons:", navButtons.length);

        navButtons.forEach((btn) => {
            btn.addEventListener("click", function (e) {
                e.preventDefault();
                e.stopPropagation();

                console.log("Nav button clicked:", this.dataset.questionId);

                if (testFinished) return;

                const questionId = parseInt(this.dataset.questionId, 10);
                const questionIndex = questions.findIndex(
                    (q) => q.id === questionId
                );

                console.log(
                    "Question ID:",
                    questionId,
                    "Index:",
                    questionIndex
                );

                if (questionIndex !== -1) {
                    currentQuestionIndex = questionIndex;
                    showQuestion(questionId, questionIndex + 1);
                }
            });
        });
    }

    // ✅ UPDATED: Support both single and multiple choice based on question data
    function setupVariantCards() {
        console.log("Setting up variant cards...");

        const variantCards = document.querySelectorAll(".variant-card");
        console.log("Found variant cards:", variantCards.length);

        variantCards.forEach((card) => {
            card.addEventListener("click", function (e) {
                if (!isTimerActive || testFinished) return;
                e.preventDefault();
                e.stopPropagation();

                console.log("Variant card clicked");

                const answerId = parseInt(this.dataset.answerId, 10);
                const questionId = parseInt(this.dataset.questionId, 10);

                console.log("Answer ID:", answerId, "Question ID:", questionId);

                const questionContainer = document.getElementById(
                    `question-${questionId}`
                );
                if (!questionContainer) return;

                // ✅ Check if this question is multiple choice
                const question = questions.find((q) => q.id === questionId);
                const isMultiple = question?.is_multiple || false;

                console.log("Question is multiple:", isMultiple);

                const allVariants =
                    questionContainer.querySelectorAll(".variant-card");
                const totalVariants = allVariants.length;

                if (isMultiple) {
                    // MULTIPLE CHOICE LOGIC
                    if (!selectedAnswers[questionId]) {
                        selectedAnswers[questionId] = [];
                    }

                    const currentSelected = selectedAnswers[questionId];
                    const isCurrentlySelected =
                        currentSelected.includes(answerId);

                    // Toggle selection
                    if (isCurrentlySelected) {
                        // Deselect
                        selectedAnswers[questionId] = currentSelected.filter(
                            (id) => id !== answerId
                        );
                        this.classList.remove("selected");
                    } else {
                        // Check if trying to select all variants
                        if (currentSelected.length >= totalVariants - 1) {
                            Swal.fire({
                                title: t("warningTitle"),
                                text: t("cannotSelectAll"),
                                icon: "warning",
                                confirmButtonText: "OK",
                                timer: 2000,
                            });
                            return;
                        }

                        // Add to selection
                        selectedAnswers[questionId].push(answerId);
                        this.classList.add("selected");
                    }

                    console.log(
                        "Selected answers for Q",
                        questionId,
                        ":",
                        selectedAnswers[questionId]
                    );
                } else {
                    // SINGLE CHOICE LOGIC (original behavior)
                    allVariants.forEach((variant) =>
                        variant.classList.remove("selected")
                    );

                    this.classList.add("selected");

                    const radioInput = questionContainer.querySelector(
                        `input[value="${answerId}"]`
                    );
                    if (radioInput) {
                        questionContainer
                            .querySelectorAll('input[type="radio"]')
                            .forEach((radio) => (radio.checked = false));
                        radioInput.checked = true;
                    }

                    selectedAnswers[questionId] = answerId; // Store as single value
                }

                // Enable/disable submit button
                const submitBtn = document.getElementById(
                    `submitBtn${questionId}`
                );
                if (submitBtn) {
                    if (isMultiple) {
                        submitBtn.disabled =
                            selectedAnswers[questionId].length === 0;
                    } else {
                        submitBtn.disabled = !selectedAnswers[questionId];
                    }
                }

                // Animation
                this.style.animation = "pulse 0.6s ease-in-out";
                setTimeout(() => {
                    this.style.animation = "";
                }, 600);
            });
        });
    }

    // ✅ MATCHING select changes
    function setupMatchingSelects() {
        console.log("Setting up matching selects...");

        const matchingSelects = document.querySelectorAll(".matching-select");
        console.log("Found matching selects:", matchingSelects.length);

        matchingSelects.forEach((select) => {
            select.addEventListener("change", function () {
                if (!isTimerActive || testFinished) return;

                const questionId = parseInt(this.dataset.questionId, 10);
                const leftKey = this.dataset.leftKey;
                const rightKey = this.value;

                console.log(
                    "Matching changed - Q:",
                    questionId,
                    "L:",
                    leftKey,
                    "R:",
                    rightKey
                );

                if (!matchingAnswers[questionId]) {
                    matchingAnswers[questionId] = {};
                }

                if (rightKey) {
                    matchingAnswers[questionId][leftKey] = rightKey;
                } else {
                    delete matchingAnswers[questionId][leftKey];
                }

                const questionContainer = document.getElementById(
                    `question-${questionId}`
                );
                const allSelects =
                    questionContainer.querySelectorAll(".matching-select");
                const allFilled = Array.from(allSelects).every(
                    (sel) => sel.value !== ""
                );

                const submitBtn = document.getElementById(
                    `submitBtn${questionId}`
                );
                if (submitBtn) {
                    submitBtn.disabled = !allFilled;
                }
            });
        });
    }

    // ✅ SEQUENCE input changes
    function setupSequenceInputs() {
        console.log("Setting up sequence inputs...");

        const sequenceInputs = document.querySelectorAll(".sequence-input");
        console.log("Found sequence inputs:", sequenceInputs.length);

        sequenceInputs.forEach((input) => {
            input.addEventListener("change", function () {
                if (!isTimerActive || testFinished) return;

                const questionId = parseInt(this.dataset.questionId, 10);
                const position = parseInt(this.dataset.position, 10);

                console.log(
                    "Sequence changed - Q:",
                    questionId,
                    "Pos:",
                    position,
                    "Val:",
                    this.value
                );

                if (!sequenceAnswers[questionId]) {
                    sequenceAnswers[questionId] = {};
                }

                sequenceAnswers[questionId][position] = this.value
                    ? this.value
                    : null;

                const submitBtn = document.getElementById(
                    `submitBtn${questionId}`
                );
                if (submitBtn) {
                    const allInputs = document.querySelectorAll(
                        `[data-question-id="${questionId}"].sequence-input`
                    );
                    const hasAllAnswers = Array.from(allInputs).every(
                        (inp) => inp.value
                    );
                    submitBtn.disabled = !hasAllAnswers;
                }
            });
        });
    }

    // ✅ SUBMIT buttons
    function setupSubmitButtons() {
        console.log("Setting up submit buttons...");

        const submitBtns = document.querySelectorAll(".submit-btn");
        console.log("Found submit buttons:", submitBtns.length);

        submitBtns.forEach((btn) => {
            btn.addEventListener("click", function (e) {
                e.preventDefault();
                e.stopPropagation();

                if (!isTimerActive || testFinished) return;

                const questionId = parseInt(this.dataset.questionId, 10);
                const question = questions.find((q) => q.id === questionId);

                console.log(
                    "Submit clicked - Q:",
                    questionId,
                    "Type:",
                    question?.type
                );

                if (!question) {
                    console.error("Question not found:", questionId);
                    return;
                }

                // Single choice (now supports multiple selections)
                if (question.type === "single_choice") {
                    const selectedAnswerIds = selectedAnswers[questionId];
                    if (!selectedAnswerIds || selectedAnswerIds.length === 0) {
                        Swal.fire({
                            title: t("warningTitle"),
                            text: t("selectAnswer"),
                            icon: "warning",
                            confirmButtonText: "OK",
                        });
                        return;
                    }
                    submitSingleChoice(questionId, selectedAnswerIds, this);
                }
                // Matching
                else if (question.type === "matching") {
                    const pairs = matchingAnswers[questionId] || {};
                    if (Object.keys(pairs).length === 0) {
                        Swal.fire({
                            title: t("warningTitle"),
                            text: t("enterMatching"),
                            icon: "warning",
                            confirmButtonText: "OK",
                        });
                        return;
                    }
                    submitMatching(questionId, pairs, this);
                }
                // Sequence
                else if (question.type === "sequence") {
                    const sequence = sequenceAnswers[questionId] || {};
                    if (Object.keys(sequence).length === 0) {
                        Swal.fire({
                            title: t("warningTitle"),
                            text: t("enterSequence"),
                            icon: "warning",
                            confirmButtonText: "OK",
                        });
                        return;
                    }
                    submitSequence(questionId, sequence, this);
                }
            });
        });
    }

    function getStudentAnswerId(questionId) {
        const input = document.getElementById(`studentAnswerId${questionId}`);
        const val = input ? input.value : "";
        console.log("Student Answer ID for Q", questionId, ":", val);
        return val;
    }

    // ✅ UPDATED: Submit single or multiple answer IDs based on question type
    function submitSingleChoice(questionId, answerData, submitBtn) {
        const studentAnswerId = getStudentAnswerId(questionId);

        if (!studentAnswerId) {
            console.error(
                "Student answer ID not found for question:",
                questionId
            );
            Swal.fire({
                title: t("errorTitle"),
                text: "Student answer ID not found",
                icon: "error",
                confirmButtonText: "OK",
            });
            return;
        }

        const question = questions.find((q) => q.id === questionId);
        const isMultiple = question?.is_multiple || false;

        let requestBody = {
            student_answer_id: studentAnswerId,
            question_type: "single_choice",
        };

        if (isMultiple) {
            // Multiple choice - send comma-separated IDs
            const answerIdsString = Array.isArray(answerData)
                ? answerData.join(",")
                : String(answerData);
            requestBody.answer_ids = answerIdsString;
        } else {
            // Single choice - send single answer_id
            requestBody.answer_id = answerData;
        }

        fetch(testData.routes.submitAnswer, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": testData.csrfToken,
            },
            body: JSON.stringify(requestBody),
        })
            .then((response) => response.json())
            .then((data) => {
                console.log("Server response:", data);
                if (data.success) {
                    handleAnswerResult(questionId, submitBtn);
                } else {
                    Swal.fire({
                        title: t("errorTitle"),
                        text: data.message || t("errorOccurred"),
                        icon: "error",
                        confirmButtonText: "OK",
                    });
                }
            })
            .catch((error) => {
                console.error("Error:", error);
                Swal.fire({
                    title: t("errorTitle"),
                    text: t("serverError"),
                    icon: "error",
                    confirmButtonText: "OK",
                });
            });
    }

    function submitMatching(questionId, pairs, submitBtn) {
        const studentAnswerId = getStudentAnswerId(questionId);

        if (!studentAnswerId) {
            console.error("Student answer ID not found");
            return;
        }

        const answerText = Object.entries(pairs)
            .map(([left, right]) => `${left}-${right}`)
            .sort()
            .join(",");

        console.log("Submitting matching answer:", answerText);

        fetch(testData.routes.submitAnswer, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": testData.csrfToken,
            },
            body: JSON.stringify({
                student_answer_id: studentAnswerId,
                answer_text: answerText,
                question_type: "matching",
            }),
        })
            .then((response) => response.json())
            .then((data) => {
                if (data.success) {
                    handleAnswerResult(questionId, submitBtn);
                } else {
                    Swal.fire({
                        title: t("errorTitle"),
                        text: data.message || t("errorOccurred"),
                        icon: "error",
                        confirmButtonText: "OK",
                    });
                }
            })
            .catch((error) => {
                console.error("Error:", error);
                Swal.fire({
                    title: t("errorTitle"),
                    text: t("serverError"),
                    icon: "error",
                    confirmButtonText: "OK",
                });
            });
    }

    function submitSequence(questionId, sequence, submitBtn) {
        const studentAnswerId = getStudentAnswerId(questionId);

        if (!studentAnswerId) {
            console.error("Student answer ID not found");
            return;
        }

        const answerText = Object.keys(sequence)
            .sort((a, b) => parseInt(a) - parseInt(b))
            .map((key) => sequence[key])
            .join(",");

        console.log("Submitting sequence answer:", answerText);

        fetch(testData.routes.submitAnswer, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": testData.csrfToken,
            },
            body: JSON.stringify({
                student_answer_id: studentAnswerId,
                answer_text: answerText,
                question_type: "sequence",
            }),
        })
            .then((response) => response.json())
            .then((data) => {
                if (data.success) {
                    handleAnswerResult(questionId, submitBtn);
                } else {
                    Swal.fire({
                        title: t("errorTitle"),
                        text: data.message || t("errorOccurred"),
                        icon: "error",
                        confirmButtonText: "OK",
                    });
                }
            })
            .catch((error) => {
                console.error("Error:", error);
                Swal.fire({
                    title: t("errorTitle"),
                    text: t("serverError"),
                    icon: "error",
                    confirmButtonText: "OK",
                });
            });
    }

    function handleAnswerResult(questionId, submitBtn) {
        if (testFinished) return;

        answeredQuestions.add(questionId);

        const navBtn = document.getElementById(`navBtn${questionId}`);
        if (navBtn) {
            navBtn.classList.remove("current");
            if (!navBtn.classList.contains("answered")) {
                navBtn.classList.add("answered");
            }

            if (!navBtn.dataset.completed) {
                completedQuestions++;
                navBtn.dataset.completed = "true";
                updateProgress();
            }
        }

        const questionContainer = document.getElementById(
            `question-${questionId}`
        );
        if (questionContainer) {
            questionContainer
                .querySelectorAll(".variant-card")
                .forEach((variant) => {
                    variant.style.pointerEvents = "none";
                    variant.classList.add("disabled");
                });

            questionContainer
                .querySelectorAll(".matching-select")
                .forEach((select) => {
                    select.disabled = true;
                });

            questionContainer
                .querySelectorAll(".sequence-input")
                .forEach((input) => {
                    input.disabled = true;
                });
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = `<i class="icofont icofont-check me-1"></i><small>Javob berildi</small>`;
        }

        setTimeout(() => {
            if (completedQuestions >= questions.length) {
                clearInterval(timerInterval);
                isTimerActive = false;
                finishTest();
            } else if (currentQuestionIndex < questions.length - 1) {
                currentQuestionIndex++;
                const nextQuestionId = questions[currentQuestionIndex].id;
                showQuestion(nextQuestionId, currentQuestionIndex + 1);
            }
        }, 1000);
    }

    function updateProgress() {
        const completedElement = document.getElementById("completedCount");
        const progressBar = document.getElementById("progressBar");

        if (completedElement) completedElement.textContent = completedQuestions;
        if (progressBar) {
            const percentage =
                questions.length > 0
                    ? (completedQuestions / questions.length) * 100
                    : 0;
            progressBar.style.width = percentage + "%";
            progressBar.setAttribute("aria-valuenow", completedQuestions);
        }
    }

    function setupFinishButton() {
        const finishBtn = document.querySelector("#finishTestBtn");
        if (finishBtn) {
            console.log("Finish button found");
            finishBtn.addEventListener("click", handleFinishClick);
        } else {
            console.warn("Finish button not found");
        }
        return finishBtn;
    }

    function handleFinishClick(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }

        Swal.fire({
            title: t("finishTitle"),
            text: t("finishText"),
            icon: "question",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#6c757d",
            confirmButtonText: t("yesFinish"),
            cancelButtonText: t("cancel"),
        }).then((result) => {
            if (result.isConfirmed) finishTest(false);
        });
    }

    function showQuestion(questionId, questionNumber) {
        console.log("Showing question:", questionId, "Number:", questionNumber);

        if (testFinished) return;

        document
            .querySelectorAll(".question-container")
            .forEach((q) => q.classList.remove("active"));

        const targetQuestion = document.getElementById(
            `question-${questionId}`
        );
        if (targetQuestion) {
            targetQuestion.classList.add("active");
            console.log("Question container shown");
        }

        document
            .querySelectorAll(".nav-btn")
            .forEach((btn) => btn.classList.remove("current"));

        const navBtn = document.getElementById(`navBtn${questionId}`);
        if (navBtn && !navBtn.classList.contains("answered")) {
            navBtn.classList.add("current");
        }

        currentQuestionId = questionId;

        const currentQuestionElement =
            document.getElementById("currentQuestion");
        if (currentQuestionElement) {
            currentQuestionElement.textContent = questionNumber;
        }

        updateNavigationButtons();

        // Restore selected answers (single or multiple selections)
        if (selectedAnswers[questionId]) {
            const questionContainer = document.getElementById(
                `question-${questionId}`
            );
            if (questionContainer) {
                const question = questions.find((q) => q.id === questionId);
                const isMultiple = question?.is_multiple || false;

                if (isMultiple && Array.isArray(selectedAnswers[questionId])) {
                    // Multiple choice - restore all selected
                    selectedAnswers[questionId].forEach((answerId) => {
                        const selectedCard = questionContainer.querySelector(
                            `[data-answer-id="${answerId}"]`
                        );
                        if (selectedCard) {
                            selectedCard.classList.add("selected");
                        }
                    });
                } else {
                    // Single choice - restore one selected
                    const answerId = selectedAnswers[questionId];
                    const selectedCard = questionContainer.querySelector(
                        `[data-answer-id="${answerId}"]`
                    );
                    if (selectedCard) {
                        selectedCard.classList.add("selected");
                        const radioInput = questionContainer.querySelector(
                            `input[value="${answerId}"]`
                        );
                        if (radioInput) radioInput.checked = true;
                    }
                }
            }
        }

        // Restore matching answers
        if (matchingAnswers[questionId]) {
            Object.keys(matchingAnswers[questionId]).forEach((leftKey) => {
                const rightKey = matchingAnswers[questionId][leftKey];
                const select = document.querySelector(
                    `[data-left-key="${leftKey}"][data-question-id="${questionId}"]`
                );
                if (select) {
                    select.value = rightKey;
                }
            });
        }

        // Restore sequence answers
        if (sequenceAnswers[questionId]) {
            Object.keys(sequenceAnswers[questionId]).forEach((position) => {
                const value = sequenceAnswers[questionId][position];
                const input = document.querySelector(
                    `[data-position="${position}"][data-question-id="${questionId}"]`
                );
                if (input) {
                    input.value = value;
                }
            });
        }

        setTimeout(() => {
            if (typeof window.renderMathContent === "function") {
                console.log("Calling renderMathContent from showQuestion");
                window.renderMathContent();
            }
        }, 200);
    }

    function updateNavigationButtons() {
        const prevBtn = document.getElementById("prevQuestionBtn");
        const nextBtn = document.getElementById("nextQuestionBtn");

        if (prevBtn) {
            prevBtn.disabled = currentQuestionIndex === 0 || testFinished;
            prevBtn.style.display =
                currentQuestionIndex === 0 ? "none" : "inline-block";
        }

        if (nextBtn) {
            nextBtn.disabled =
                currentQuestionIndex === questions.length - 1 || testFinished;
            nextBtn.style.display =
                currentQuestionIndex === questions.length - 1
                    ? "none"
                    : "inline-block";
        }
    }

    function finishTest(isAutomatic = false) {
        if (testFinished && !isAutomatic) return;
        if (!isAutomatic && !testFinished) testFinished = true;

        clearInterval(timerInterval);
        isTimerActive = false;

        document.querySelectorAll(".nav-btn").forEach((btn) => {
            btn.disabled = true;
            btn.style.pointerEvents = "none";
        });

        if (!testData || !testData.routes || !testData.routes.finish) {
            Swal.fire({
                title: t("errorTitle"),
                text: "Test yakunlash uchun yo'l topilmadi!",
                icon: "error",
                confirmButtonText: "OK",
            }).then(() => {
                window.location.href = "/student/home";
            });
            return;
        }

        fetch(testData.routes.finish, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": testData.csrfToken || "",
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
            body: JSON.stringify({}),
        })
            .then((response) => {
                if (!response.ok) {
                    return response.json().then((err) => {
                        throw new Error(err.message || "Server xatosi");
                    });
                }
                return response.json();
            })
            .then((data) => {
                if (data.success) {
                    showResultsModal(data);
                } else {
                    Swal.fire({
                        title: t("errorTitle"),
                        text: data.message || t("errorOccurred"),
                        icon: "error",
                        confirmButtonText: "OK",
                    }).then(() => {
                        if (data.redirect_url) {
                            window.location.href = data.redirect_url;
                        }
                    });
                }
            })
            .catch((error) => {
                console.error("Finish test error:", error);
                Swal.fire({
                    title: t("errorTitle"),
                    text: error.message || t("serverError"),
                    icon: "error",
                    confirmButtonText: "OK",
                }).then(() => {
                    window.location.href = "/student/home";
                });
            });
    }

    function showResultsModal(data) {
        const totalAnswered = completedQuestions;
        const usedMinutes = Math.floor(
            (totalTimeInSeconds - remainingTime) / 60
        );
        const usedSeconds = (totalTimeInSeconds - remainingTime) % 60;

        Swal.fire({
            title: t("testFinished"),
            html: `
                <div class="text-start">
                    <p><strong>${t(
                        "answeredQuestions"
                    )}:</strong> ${totalAnswered} / ${questions.length}</p>
                    <p><strong>${t("correctAnswers")}:</strong> ${
                data.correct_answers || 0
            }</p>
                    <p><strong>${t("score")}:</strong> ${data.score || 0}%</p>
                    <p><strong>${t(
                        "timeUsed"
                    )}:</strong> ${usedMinutes}:${usedSeconds
                .toString()
                .padStart(2, "0")}</p>
                </div>
            `,
            icon: "success",
            confirmButtonText: t("logout"),
            allowOutsideClick: false,
            allowEscapeKey: false,
        }).then(() => {
            if (testData.routes && testData.routes.logout) {
                const form = document.createElement("form");
                form.method = "POST";
                form.action = testData.routes.logout;

                const csrfInput = document.createElement("input");
                csrfInput.type = "hidden";
                csrfInput.name = "_token";
                csrfInput.value = testData.csrfToken;
                form.appendChild(csrfInput);

                document.body.appendChild(form);
                form.submit();
            } else {
                window.location.href = "/student/home";
            }
        });
    }

    window.showQuestion = showQuestion;
    window.finishTest = finishTest;
    ``;
    console.log("Starting initialization...");
    startTimer();
    setupFinishButton();
    setupNavigationButtons();
    setupVariantCards();
    setupMatchingSelects();
    setupSequenceInputs();
    setupSubmitButtons();
    updateNavigationButtons();

    if (questions.length > 0) {
        showQuestion(questions[0].id, 1);
    }

    console.log("=== INITIALIZATION COMPLETE ===");
});

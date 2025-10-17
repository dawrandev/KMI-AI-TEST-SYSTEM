document.addEventListener("DOMContentLoaded", function () {
    const questions = window.questions || [];
    const testData = window.testData || {};

    const defaultTranslations = {
        timeUpTitle: "Vaqt tugadi!",
        timeUpText: "Test avtomatik yakunlanmoqda...",
        warningTitle: "Ogohlantirish!",
        selectAnswer: "Iltimos javob tanlang!",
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
    let selectedAnswers = {};
    let completedQuestions = 0;
    let answeredQuestions = new Set();

    // ✅ Vaqt sekundlarda keladi
    let totalTimeInSeconds = Math.floor(testData.timeLimit || 0);
    let remainingTime = totalTimeInSeconds;
    let timerInterval;
    let isTimerActive = true;
    let testFinished = false;

    function startTimer() {
        const timerDisplay = document.getElementById("timerDisplay");
        const progressCircle = document.getElementById("progressCircle");
        if (!timerDisplay) return;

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
        const prevBtn = document.getElementById("prevQuestionBtn");
        if (prevBtn) {
            prevBtn.addEventListener("click", function () {
                if (currentQuestionIndex > 0 && !testFinished) {
                    currentQuestionIndex--;
                    const prevQuestionId = questions[currentQuestionIndex].id;
                    showQuestion(prevQuestionId, currentQuestionIndex + 1);
                }
            });
        }

        const nextBtn = document.getElementById("nextQuestionBtn");
        if (nextBtn) {
            nextBtn.addEventListener("click", function () {
                if (
                    currentQuestionIndex < questions.length - 1 &&
                    !testFinished
                ) {
                    currentQuestionIndex++;
                    const nextQuestionId = questions[currentQuestionIndex].id;
                    showQuestion(nextQuestionId, currentQuestionIndex + 1);
                }
            });
        }

        document.querySelectorAll(".nav-btn").forEach(function (btn) {
            btn.addEventListener("click", function () {
                if (testFinished) return;
                const questionId = parseInt(this.dataset.questionId, 10);
                const questionIndex = questions.findIndex(
                    (q) => q.id === questionId
                );
                if (questionIndex !== -1) {
                    currentQuestionIndex = questionIndex;
                    showQuestion(questionId, questionIndex + 1);
                }
            });
        });
    }

    document.querySelectorAll(".variant-card").forEach(function (card) {
        card.addEventListener("click", function (e) {
            if (!isTimerActive || testFinished) return;
            e.preventDefault();
            e.stopPropagation();

            const answerId = parseInt(this.dataset.answerId, 10);
            const questionId = parseInt(this.dataset.questionId, 10);
            const questionContainer = document.getElementById(
                `question-${questionId}`
            );
            if (!questionContainer) return;

            const allVariants =
                questionContainer.querySelectorAll(".variant-card");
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

            selectedAnswers[questionId] = answerId;
            const submitBtn = document.getElementById(`submitBtn${questionId}`);
            if (submitBtn) submitBtn.disabled = false;

            this.style.animation = "pulse 0.6s ease-in-out";
        });
    });

    document.querySelectorAll(".submit-btn").forEach(function (btn) {
        btn.addEventListener("click", function (e) {
            if (!isTimerActive || testFinished) return;
            e.preventDefault();

            const questionId = parseInt(this.dataset.questionId, 10);
            const selectedAnswerId = selectedAnswers[questionId];

            if (!selectedAnswerId) {
                Swal.fire({
                    title: t("warningTitle"),
                    text: t("selectAnswer"),
                    icon: "warning",
                    confirmButtonText: "OK",
                });
                return;
            }

            if (testData.routes && testData.routes.submitAnswer) {
                submitAnswerToServer(questionId, selectedAnswerId, this);
            }
        });
    });

    function submitAnswerToServer(questionId, answerId, submitBtn) {
        const questionContainer = document.getElementById(
            `question-${questionId}`
        );
        const selectedCard = questionContainer?.querySelector(
            `[data-answer-id="${answerId}"]`
        );
        const studentAnswerId = selectedCard?.dataset.studentAnswerId;

        if (!studentAnswerId) {
            console.error("Student answer ID not found");
            return;
        }

        fetch(testData.routes.submitAnswer, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": testData.csrfToken,
            },
            body: JSON.stringify({
                student_answer_id: studentAnswerId,
                answer_id: answerId,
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
            .catch(() => {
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
            // ✅ Faqat "answered" klassini qo'shamiz (ko'k rang)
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
        if (finishBtn) finishBtn.addEventListener("click", handleFinishClick);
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
        if (testFinished) return;

        document
            .querySelectorAll(".question-container")
            .forEach((q) => q.classList.remove("active"));

        const targetQuestion = document.getElementById(
            `question-${questionId}`
        );
        if (targetQuestion) targetQuestion.classList.add("active");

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

        if (selectedAnswers[questionId]) {
            const selectedAnswerId = selectedAnswers[questionId];
            const questionContainer = document.getElementById(
                `question-${questionId}`
            );
            if (questionContainer) {
                const selectedCard = questionContainer.querySelector(
                    `[data-answer-id="${selectedAnswerId}"]`
                );
                if (selectedCard) {
                    selectedCard.classList.add("selected");
                    const radioInput = questionContainer.querySelector(
                        `input[value="${selectedAnswerId}"]`
                    );
                    if (radioInput) radioInput.checked = true;
                }
            }
        }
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
                // ✅ Response statusni tekshiramiz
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

    startTimer();
    if (questions.length > 0) {
        showQuestion(questions[0].id, 1);
    }

    setTimeout(() => {
        setupFinishButton();
        setupNavigationButtons();
        updateNavigationButtons();
    }, 500);

    // Test.js - Test sahifasi uchun JavaScript
    document.addEventListener("DOMContentLoaded", function () {
        // Initial MathJax render
        if (window.MathJax && window.MathJax.typesetPromise) {
            window.MathJax.typesetPromise().catch((err) =>
                console.error("MathJax render error:", err)
            );
        }

        // Javob tanlash
        document.querySelectorAll(".variant-card").forEach((card) => {
            card.addEventListener("click", function () {
                const questionId = this.dataset.questionId;
                const answerId = this.dataset.answerId;
                const radio = this.querySelector('input[type="radio"]');

                // Radio buttonni belgilash
                radio.checked = true;

                // Boshqa variantlardan active classni olib tashlash
                document
                    .querySelectorAll(`[data-question-id="${questionId}"]`)
                    .forEach((c) => {
                        c.classList.remove("active");
                    });

                // Tanlangan variantga active class qo'shish
                this.classList.add("active");

                // Submit tugmasini faollashtirish
                const submitBtn = document.getElementById(
                    `submitBtn${questionId}`
                );
                if (submitBtn) {
                    submitBtn.disabled = false;
                }
            });
        });

        // Javobni tasdiqlash
        document.querySelectorAll(".submit-btn").forEach((btn) => {
            btn.addEventListener("click", function () {
                const questionId = this.dataset.questionId;
                const selectedCard = document.querySelector(
                    `.variant-card[data-question-id="${questionId}"].active`
                );

                if (!selectedCard) {
                    alert(window.translations.selectAnswer);
                    return;
                }

                const answerId = selectedCard.dataset.answerId;
                const studentAnswerId = selectedCard.dataset.studentAnswerId;

                // AJAX so'rov yuborish
                submitAnswer(questionId, answerId, studentAnswerId);
            });
        });

        // Navigatsiya tugmalari
        document.querySelectorAll(".nav-btn").forEach((btn) => {
            btn.addEventListener("click", function () {
                const questionId = this.dataset.questionId;
                const questionNumber = this.dataset.questionNumber;

                // Barcha question-containerlarni yashirish
                document
                    .querySelectorAll(".question-container")
                    .forEach((container) => {
                        container.classList.remove("active");
                    });

                // Tanlangan savolni ko'rsatish
                const questionContainer = document.getElementById(
                    `question-${questionId}`
                );
                if (questionContainer) {
                    questionContainer.classList.add("active");

                    // Current question raqamini yangilash
                    document.getElementById("currentQuestion").textContent =
                        questionNumber;

                    // Navigation buttonlarni yangilash
                    document.querySelectorAll(".nav-btn").forEach((navBtn) => {
                        navBtn.classList.remove("current");
                    });
                    this.classList.add("current");

                    // MathJax render for newly visible question
                    if (window.MathJax && window.MathJax.typesetPromise) {
                        window.MathJax.typesetPromise([
                            questionContainer,
                        ]).catch((err) =>
                            console.error("MathJax render error:", err)
                        );
                    }
                }
            });
        });

        // Timer
        if (window.testData && window.testData.timeLimit) {
            startTimer(window.testData.timeLimit);
        }

        // Testni tugatish
        const finishBtn = document.getElementById("finishTestBtn");
        if (finishBtn) {
            finishBtn.addEventListener("click", function () {
                if (confirm(window.translations.finishText)) {
                    finishTest();
                }
            });
        }
    });

    // Javobni yuborish funksiyasi
    function submitAnswer(questionId, answerId, studentAnswerId) {
        const data = {
            question_id: questionId,
            answer_id: answerId,
            student_answer_id: studentAnswerId || null,
            _token: window.testData.csrfToken,
        };

        fetch(window.testData.routes.submitAnswer, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": window.testData.csrfToken,
            },
            body: JSON.stringify(data),
        })
            .then((response) => response.json())
            .then((data) => {
                if (data.success) {
                    // Nav buttonni completed qilish
                    const navBtn = document.querySelector(
                        `[data-question-id="${questionId}"]`
                    );
                    if (navBtn) {
                        navBtn.classList.add("completed");
                    }

                    // Submit buttonni disable qilish
                    const submitBtn = document.getElementById(
                        `submitBtn${questionId}`
                    );
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.classList.add("btn-success");
                        submitBtn.innerHTML =
                            '<i class="icofont icofont-check-circled me-1"></i><small>Tasdiqlandi</small>';
                    }

                    // Progressni yangilash
                    updateProgress();

                    // Keyingi savolga o'tish
                    moveToNextQuestion(questionId);
                } else {
                    alert(data.message || window.translations.errorOccurred);
                }
            })
            .catch((error) => {
                console.error("Error:", error);
                alert(window.translations.serverError);
            });
    }

    // Keyingi savolga o'tish
    function moveToNextQuestion(currentQuestionId) {
        const currentContainer = document.getElementById(
            `question-${currentQuestionId}`
        );
        const nextContainer = currentContainer.nextElementSibling;

        if (
            nextContainer &&
            nextContainer.classList.contains("question-container")
        ) {
            setTimeout(() => {
                const nextQuestionId = nextContainer.id.replace(
                    "question-",
                    ""
                );
                const nextNavBtn = document.querySelector(
                    `[data-question-id="${nextQuestionId}"]`
                );
                if (nextNavBtn) {
                    nextNavBtn.click();
                }
            }, 500);
        }
    }

    // Progress yangilash
    function updateProgress() {
        const completed =
            document.querySelectorAll(".nav-btn.completed").length;
        const total = window.testData.totalQuestions;
        const percentage = (completed / total) * 100;

        document.getElementById("completedCount").textContent = completed;
        const progressBar = document.getElementById("progressBar");
        if (progressBar) {
            progressBar.style.width = percentage + "%";
            progressBar.setAttribute("aria-valuenow", completed);
        }
    }

    // Timer
    function startTimer(seconds) {
        let timeRemaining = seconds;
        const circumference = 2 * Math.PI * 35; // r=35

        const timer = setInterval(() => {
            timeRemaining--;

            const minutes = Math.floor(timeRemaining / 60);
            const secs = timeRemaining % 60;

            document.getElementById(
                "timerDisplay"
            ).textContent = `${minutes}:${secs.toString().padStart(2, "0")}`;

            // Progress circle yangilash
            const offset =
                circumference - (timeRemaining / seconds) * circumference;
            document.getElementById("progressCircle").style.strokeDashoffset =
                offset;

            // Vaqt tugadi
            if (timeRemaining <= 0) {
                clearInterval(timer);
                alert(window.translations.timeUpText);
                finishTest();
            }

            // Oxirgi daqiqada rangni o'zgartirish
            if (timeRemaining <= 60) {
                document.getElementById("progressCircle").style.stroke =
                    "#ef4444";
            }
        }, 1000);
    }

    // Testni tugatish
    function finishTest() {
        if (!window.testData.routes.finish) {
            alert(window.translations.noFinishRoute);
            return;
        }

        fetch(window.testData.routes.finish, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": window.testData.csrfToken,
            },
        })
            .then((response) => response.json())
            .then((data) => {
                if (data.success) {
                    window.location.href =
                        data.redirect || window.testData.routes.logout;
                } else {
                    alert(data.message || window.translations.errorOccurred);
                }
            })
            .catch((error) => {
                console.error("Error:", error);
                alert(window.translations.serverError);
            });
    }
});

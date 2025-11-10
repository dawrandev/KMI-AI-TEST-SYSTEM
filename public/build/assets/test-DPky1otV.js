document.addEventListener("DOMContentLoaded", function () {
    const d = window.questions || [],
        u = window.testData || {};
    const $ = {
            timeUpTitle: "Vaqt tugadi!",
            timeUpText: "Test avtomatik yakunlanmoqda...",
            warningTitle: "Ogohlantirish!",
            selectAnswer: "Iltimos javob tanlang!",
            enterSequence: "Iltimos ketma-ketlik kiriting!",
            enterMatching: "Iltimos barcha juftliklarni tanlang!",
            invalidSequence: "Noto'g'ri ketma-ketlik! 1 dan N gacha bo'lgan raqamlarni takrorlanmay kiriting.",
            errorTitle: "Xato!",
            errorOccurred: "Xatolik yuz berdi",
            serverError: "Serverga ulanib bo'lmaydi",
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
        },
        A = window.translations || $;

    function r(e) {
        return window.translations && typeof window.translations[e] < "u"
            ? window.translations[e]
            : A && typeof A[e] < "u"
            ? A[e]
            : $[e] || e;
    }

    let y = 0,
        p = {},
        E = {},
        S = {},
        T = 0,
        O = new Set(),
        I = Math.floor(u.timeLimit || 600);
    (!I || I <= 0) && (I = 600);
    let w = I,
        b,
        v = !0,
        h = !1;

    function F() {
        d.forEach((e) => {
            if (e.is_answered) {
                const t = e.id,
                    n = document.getElementById(`navBtn${t}`),
                    i = document.getElementById(`submitBtn${t}`),
                    s = document.getElementById(`question-${t}`);

                n && (n.classList.add("answered"), n.dataset.completed || (T++, (n.dataset.completed = "true")));
                i && ((i.disabled = !0), (i.innerHTML = '<i class="icofont icofont-check me-1"></i><small>Javob berildi</small>'));
                
                if (s) {
                    s.querySelectorAll(".variant-card").forEach((o) => { o.style.pointerEvents = "none"; o.classList.add("disabled"); });
                    s.querySelectorAll(".matching-select").forEach((o) => { o.disabled = !0; });
                    s.querySelectorAll(".sequence-input").forEach((o) => { o.disabled = !0; });
                }

                O.add(t);

                if (e.type === "single_choice") {
                    if (e.selected_answer_text && e.selected_answer_text.includes(",")) {
                        const o = e.selected_answer_text.split(",").map((l) => parseInt(l.trim()));
                        p[t] = o;
                        o.forEach((l) => {
                            const c = s.querySelector(`[data-answer-id="${l}"]`);
                            c && c.classList.add("selected");
                        });
                    } else if (e.selected_answer_id) {
                        p[t] = e.selected_answer_id;
                        const o = s.querySelector(`[data-answer-id="${e.selected_answer_id}"]`);
                        o && o.classList.add("selected");
                        const l = s.querySelector(`input[value="${e.selected_answer_id}"]`);
                        l && (l.checked = !0);
                    }
                }

                if (e.type === "matching" && e.selected_answer_text) {
                    const o = e.selected_answer_text.split(",");
                    E[t] = {};
                    o.forEach((l) => {
                        const [c, f] = l.split("-");
                        if (c && f) {
                            E[t][c.trim()] = f.trim();
                            const a = s.querySelector(`[data-left-key="${c.trim()}"][data-question-id="${t}"]`);
                            a && (a.value = f.trim());
                        }
                    });
                }

                if (e.type === "sequence" && e.selected_answer_text) {
                    const o = e.selected_answer_text.split(",").map((l) => l.trim());
                    S[t] = {};
                    o.forEach((l, c) => {
                        S[t][c] = l;
                        const f = s.querySelector(`[data-position="${c}"][data-question-id="${t}"]`);
                        f && (f.value = l);
                    });
                }
            }
        });
        L();
    }

    function M() {
        const e = document.getElementById("timerDisplay"),
            t = document.getElementById("progressCircle");
        if (!e) return;

        let n = 0;
        t && ((n = 2 * Math.PI * 35), (t.style.strokeDasharray = `${n} ${n}`), (t.style.strokeDashoffset = 0), (t.style.transition = "stroke-dashoffset 1s linear"));
        e.textContent = C(w);

        b = setInterval(function () {
            if (!(!v || h)) {
                w--, w < 0 && (w = 0), (e.textContent = C(w));
                if (t && n > 0) {
                    const i = u.totalDuration || I,
                        o = (i - w) / i,
                        l = n * o;
                    t.style.strokeDashoffset = l;
                    w <= 300 ? t.style.stroke = "#ef4444" : w <= 600 && (t.style.stroke = "#f59e0b");
                }
                w <= 0 && (clearInterval(b), j());
            }
        }, 1e3);
    }

    function C(e) {
        const t = Math.floor(e / 60);
        let n = e % 60;
        return n < 10 && (n = "0" + n), `${t}:${n}`;
    }

    function j() {
        if (h) return;
        v = !1;
        h = !0;
        document.querySelectorAll(".variant-card").forEach((e) => { e.style.pointerEvents = "none"; e.classList.add("disabled"); });
        document.querySelectorAll(".matching-select").forEach((e) => { e.disabled = !0; });
        document.querySelectorAll(".sequence-input").forEach((e) => { e.disabled = !0; });
        document.querySelectorAll(".submit-btn").forEach((e) => (e.disabled = !0));

        Swal.fire({
            title: r("timeUpTitle"),
            text: r("timeUpText"),
            icon: "warning",
            timer: 2e3,
            timerProgressBar: !0,
            showConfirmButton: !1,
            allowOutsideClick: !1,
        }).then(() => q(!0));
    }

    function K() {
        document.querySelectorAll(".nav-btn").forEach((t) => {
            t.addEventListener("click", function (n) {
                n.preventDefault(), n.stopPropagation();
                if (h) return;
                const i = parseInt(this.dataset.questionId, 10),
                    s = d.findIndex((o) => o.id === i);
                s !== -1 && ((y = s), B(i, s + 1));
            });
        });
    }

    function N() {
        document.querySelectorAll(".variant-card").forEach((t) => {
            t.addEventListener("click", function (n) {
                if (!v || h || this.classList.contains("disabled") || this.style.pointerEvents === "none") return;
                n.preventDefault(), n.stopPropagation();

                const i = parseInt(this.dataset.answerId, 10),
                    s = parseInt(this.dataset.questionId, 10),
                    o = document.getElementById(`question-${s}`);
                if (!o) return;

                const l = d.find((m) => m.id === s),
                    c = (l?.is_multiple) || !1,
                    f = o.querySelectorAll(".variant-card"),
                    a = f.length;

                if (c) {
                    p[s] || (p[s] = []);
                    const m = p[s];
                    if (m.includes(i)) p[s] = m.filter((G) => G !== i), this.classList.remove("selected");
                    else {
                        if (m.length >= a - 1) {
                            Swal.fire({ title: r("warningTitle"), text: r("cannotSelectAll"), icon: "warning", confirmButtonText: "OK", timer: 2e3 });
                            return;
                        }
                        p[s].push(i), this.classList.add("selected");
                    }
                } else {
                    f.forEach((x) => x.classList.remove("selected")), this.classList.add("selected");
                    const m = o.querySelector(`input[value="${i}"]`);
                    m && (o.querySelectorAll('input[type="radio"]').forEach((x) => (x.checked = !1)), (m.checked = !0)), (p[s] = i);
                }

                const g = document.getElementById(`submitBtn${s}`);
                g && (c ? (g.disabled = p[s].length === 0) : (g.disabled = !p[s]));
                this.style.animation = "pulse 0.6s ease-in-out";
                setTimeout(() => { this.style.animation = ""; }, 600);
            });
        });
    }

    // ... Q(), P(), U(), J(), R(), X(), _, L(), V(), z(), B(), D(), q(), H() funksiyalari shunchaki debugsiz qoladi

    window.showQuestion = B;
    window.finishTest = q;

    M();
    V();
    K();
    N();
    Q();
    P();
    U();
    D();
    F();
    d.length > 0 && B(d[0].id, 1);
});

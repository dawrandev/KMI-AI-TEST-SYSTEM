window.selectSubject=function(l){const d=$("#languageFilterMain").val();window.location.href=`${window.routes.index}?subject_id=${l}&language_id=${d}`};$(document).ready(function(){if($(".js-select2").select2({width:"100%"}),window.pageData.showSubjects){let t=function(n){$("#subjectsContainer").html('<div class="col-12 text-center py-5"><div class="spinner-border text-primary"></div></div>'),$.get(`${window.routes.subjectsByLang}/${n}`).done(function(o){let a="";o.forEach(e=>{var s;const i=((s=e.translations[0])==null?void 0:s.name)??"No name",c=e.questions_count??0;a+=`
                            <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                                <div class="card subject-card h-100" onclick="selectSubject(${e.id})">
                                    <div class="card-body text-center d-flex flex-column justify-content-center">
                                        <div class="subject-icon mb-3">
                                            <i class="icofont icofont-book"></i>
                                        </div>
                                        <h5 class="card-title mb-2">${i}</h5>
                                        <div class="questions-count">${c} questions</div>
                                    </div>
                                </div>
                            </div>`}),o.length===0&&(a=`
                            <div class="col-12 text-center py-5">
                                <i class="icofont icofont-book text-muted" style="font-size: 4rem;"></i>
                                <h5 class="text-muted">No subjects found</h5>
                            </div>`),$("#subjectsContainer").html(a)}).fail(function(){$("#subjectsContainer").html('<div class="col-12"><div class="alert alert-danger">Error loading subjects</div></div>')})};var d=t;$("#languageFilterMain").on("change",function(){const n=$(this).val();t(n)})}else{let o=function(e,i){$("#topicFilter").prop("disabled",!0).html('<option value="">Loading...</option>'),$.get(window.routes.topicsBySubjectLang,{subject:e,language:i}).done(function(c){$("#topicFilter").prop("disabled",!1).html('<option value="">All Topics</option>'),c.forEach(s=>{var r;const u=((r=s.translations[0])==null?void 0:r.name)??"No name";$("#topicFilter").append(`<option value="${s.id}">${u}</option>`)})}).fail(function(){$("#topicFilter").prop("disabled",!1).html('<option value="">All Topics</option>'),alert(window.translations.errorLoading)})};var p=o;const t=window.pageData.subjectId,n=window.pageData.languageId;t&&o(t,n),$("#languageFilter").on("change",function(){const e=$(this).val();o(t,e)}),$("#applyFilters").on("click",function(){const e=new URLSearchParams,i=$("#languageFilter").val(),c=$("#topicFilter").val(),s=$("#searchInput").val();i&&e.append("language_id",i),t&&e.append("subject_id",t),c&&e.append("topic_id",c),s&&e.append("search",s),window.location.href=`${window.routes.index}?${e.toString()}`});let a;$("#searchInput").on("keyup",function(e){if(e.which===13)return;clearTimeout(a);const i=$(this).val();(i.length>=3||i.length===0)&&(a=setTimeout(()=>{const c={search:i,language_id:$("#languageFilter").val(),subject_id:t,topic_id:$("#topicFilter").val()};$("#questionsContainer").html(`
                        <div class="text-center py-5">
                            <div class="spinner-border text-primary" role="status"></div>
                            <p class="mt-2 text-muted">Searching...</p>
                        </div>`),$.ajax({url:window.routes.index,type:"GET",data:c,dataType:"html",success:function(s){$("#questionsContainer").html(s),window.MathJax&&MathJax.typesetPromise()},error:function(){$("#questionsContainer").html('<div class="alert alert-danger">Error loading questions</div>')}})},500))})}$("#backToSubjects").on("click",function(){window.location.href=window.routes.index}),$(document).on("click",".view-question-btn",function(){const t=$(this).data("question-id"),n=$(this).data("language-id");$("#questionModal").modal("show"),$("#questionModalBody").html(`
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status"></div>
            </div>`),$.get(window.routes.show.replace(":id",t),{language_id:n}).done(function(o){o.success?l(o.data):$("#questionModalBody").html(`<div class="alert alert-danger">${window.translations.errorLoadingDetails}</div>`)}).fail(function(){$("#questionModalBody").html(`<div class="alert alert-danger">${window.translations.errorLoadingDetails}</div>`)})});function l(t){var o;let n=`
            <div class="mb-4">
                <h6 class="text-primary mb-3"><i class="icofont icofont-question-circle me-2"></i>${window.translations.question}</h6>
                <div class="p-3 bg-light rounded"><p class="mb-0 fs-6 text-dark fw-semibold">${t.text??"No text available"}</p></div>
            </div>`;((o=t.answers)==null?void 0:o.length)>0&&(n+=`<div><h6 class="text-success mb-3"><i class="icofont icofont-ui-check me-2"></i>${window.translations.answerOptions}</h6>`,t.answers.forEach((a,e)=>{const i=a.is_correct;n+=`
                    <div class="answer-item mb-3 p-3 rounded ${i?"correct bg-success bg-opacity-25 border-success":"incorrect bg-light border-secondary"}" style="border: 1px solid;">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge ${i?"bg-success":"bg-secondary"}">${String.fromCharCode(65+e)}</span>
                            ${i?'<i class="icofont icofont-check-circled text-success fs-5"></i>':""}
                        </div>
                        <p class="mb-0 text-dark">${a.text??"No text available"}</p>
                    </div>`}),n+="</div>"),$("#questionModalBody").html(n),window.MathJax&&MathJax.typesetPromise()}$(document).on("click",".delete-btn",function(){const t=$(this).data("question-id");confirm(window.translations.deleteConfirmText)&&$.ajax({url:`${window.routes.destroy}/${t}`,method:"DELETE",headers:{"X-CSRF-TOKEN":$('meta[name="csrf-token"]').attr("content")},success:function(){location.reload()},error:function(){alert(window.translations.deleteError)}})})});

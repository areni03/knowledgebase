// ============================================================
// assets/js/main.js
// All JavaScript for the Knowledge Base project
// Covers:
//   1. Category chain dropdowns (Category → Sub → Sub-title)
//   2. Live search with debounce
//   3. Dismissible announcement bar
//   4. Styled delete confirmation modal
//   5. Auto-refresh dashboard counts
//   6. Flag and answer form AJAX submit (no page reload)
//   7. TinyMCE initialisation (solutions form)
// ============================================================

'use strict';

// ── Run everything after the page is fully loaded ─────────────
document.addEventListener('DOMContentLoaded', function () {
    initCategoryChain();
    initAnnouncementDismiss();
    initDeleteModals();
    initLiveSearch();
    initAjaxForms();
    initDashboardRefresh();
    initTinyMCE();
});


// ============================================================
// 1. CATEGORY CHAIN DROPDOWNS
//    Category → Sub-category → Sub-title
//    Each dropdown loads from the server when the parent changes
// ============================================================
function initCategoryChain() {
    const catSelect    = document.getElementById('chain_category');
    const subSelect    = document.getElementById('chain_subcategory');
    const subSubSelect = document.getElementById('chain_subsubtitle');
    const hiddenInput  = document.getElementById('category_id');

    // Only run if these elements exist on the page
    if (!catSelect) return;

    // When top-level category changes → load sub-categories
    catSelect.addEventListener('change', function () {
        const parentId = this.value;

        // Reset downstream dropdowns
        resetSelect(subSelect,    '-- Select sub-category --');
        resetSelect(subSubSelect, '-- Select sub-title --');
        if (hiddenInput) hiddenInput.value = parentId; // use category itself if no sub

        if (!parentId) return;

        // Fetch sub-categories from server
        fetchChildren(parentId, subSelect);
    });

    // When sub-category changes → load sub-titles
    if (subSelect) {
        subSelect.addEventListener('change', function () {
            const parentId = this.value;

            resetSelect(subSubSelect, '-- Select sub-title --');
            if (hiddenInput) hiddenInput.value = parentId; // use sub-cat if no sub-title

            if (!parentId) return;

            fetchChildren(parentId, subSubSelect);
        });
    }

    // When sub-title changes → set as final selected category
    if (subSubSelect) {
        subSubSelect.addEventListener('change', function () {
            if (hiddenInput) hiddenInput.value = this.value || subSelect.value || catSelect.value;
        });
    }

    // Fetch children of a parent category from the server
    function fetchChildren(parentId, targetSelect) {
        targetSelect.disabled = true;
        targetSelect.innerHTML = '<option>Loading...</option>';

        fetch('/includes/get_categories.php?parent_id=' + encodeURIComponent(parentId))
            .then(function (res) { return res.json(); })
            .then(function (data) {
                targetSelect.innerHTML = '<option value="">-- Select --</option>';
                if (data.length === 0) {
                    targetSelect.innerHTML = '<option value="">No sub-categories found</option>';
                } else {
                    data.forEach(function (cat) {
                        const opt = document.createElement('option');
                        opt.value       = cat.id;
                        opt.textContent = cat.name;
                        targetSelect.appendChild(opt);
                    });
                }
                targetSelect.disabled = false;
            })
            .catch(function () {
                targetSelect.innerHTML = '<option value="">Error loading — refresh page</option>';
                targetSelect.disabled = false;
            });
    }

    // Helper to reset a select dropdown
    function resetSelect(selectEl, placeholder) {
        if (!selectEl) return;
        selectEl.innerHTML = '<option value="">' + placeholder + '</option>';
        selectEl.disabled  = true;
    }
}


// ============================================================
// 2. LIVE SEARCH WITH DEBOUNCE
//    Waits 400ms after user stops typing then searches
//    Shows results below the search box without page reload
// ============================================================
function initLiveSearch() {
    const searchInput   = document.getElementById('live-search-input');
    const resultsBox    = document.getElementById('live-search-results');
    const searchForm    = document.getElementById('search-form');

    if (!searchInput || !resultsBox) return;

    let debounceTimer = null;

    searchInput.addEventListener('input', function () {
        const query = this.value.trim();

        // Clear previous timer
        clearTimeout(debounceTimer);

        if (query.length < 2) {
            resultsBox.innerHTML = '';
            resultsBox.style.display = 'none';
            return;
        }

        // Show loading indicator
        resultsBox.style.display = 'block';
        resultsBox.innerHTML = '<div style="padding:16px;color:#718096;font-size:0.9rem">🔍 Searching...</div>';

        // Wait 400ms then search
        debounceTimer = setTimeout(function () {
            fetch('/includes/search.php?q=' + encodeURIComponent(query))
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    renderSearchResults(data, query, resultsBox);
                })
                .catch(function () {
                    resultsBox.innerHTML = '<div style="padding:16px;color:#dc2626">Error searching. Please try again.</div>';
                });
        }, 400);
    });

    // Hide results when clicking outside
    document.addEventListener('click', function (e) {
        if (!searchInput.contains(e.target) && !resultsBox.contains(e.target)) {
            resultsBox.style.display = 'none';
        }
    });

    // Show results again when clicking back into input
    searchInput.addEventListener('focus', function () {
        if (resultsBox.innerHTML.trim() !== '') {
            resultsBox.style.display = 'block';
        }
    });
}

function renderSearchResults(data, query, container) {
    if (data.length === 0) {
        container.innerHTML = `
            <div style="padding:20px;text-align:center">
                <div style="font-size:1.1rem;color:#dc2626;margin-bottom:8px">🚩 No answer found</div>
                <div style="font-size:0.88rem;color:#718096;margin-bottom:14px">
                    No results for "<strong>${escHtml(query)}</strong>"
                </div>
                <button onclick="showFlagForm('${escHtml(query)}')"
                        class="btn btn-danger btn-sm" style="margin-right:8px">
                    🚩 Raise Flag
                </button>
                <button onclick="showAnswerForm('${escHtml(query)}')"
                        class="btn btn-success btn-sm">
                    💡 Submit Answer
                </button>
            </div>`;
        return;
    }

    let html = `<div style="padding:8px 16px;font-size:0.8rem;color:#718096;border-bottom:1px solid #f1f5f9">
                    ${data.length} result(s) for "<strong>${escHtml(query)}</strong>"
                </div>`;

    data.forEach(function (sol) {
        html += `
        <div class="live-result-item" onclick="expandResult(this)" style="padding:14px 16px;cursor:pointer;border-bottom:1px solid #f1f5f9">
            <div style="font-weight:600;color:#1e293b;font-size:0.95rem;margin-bottom:4px">
                ${escHtml(sol.question)}
            </div>
            <div style="font-size:0.82rem;color:#718096">
                📁 ${escHtml(sol.category_name || '—')}
            </div>
            <div class="result-full-answer" style="display:none;margin-top:12px;padding-top:12px;border-top:1px solid #f1f5f9;font-size:0.92rem;line-height:1.7;color:#334155">
                ${sol.answer}
            </div>
        </div>`;
    });

    container.innerHTML = html;
}

// Expand/collapse a live result to show full answer
function expandResult(el) {
    const answer = el.querySelector('.result-full-answer');
    if (!answer) return;
    const isOpen = answer.style.display === 'block';
    answer.style.display = isOpen ? 'none' : 'block';
    el.style.background   = isOpen ? '' : '#f8fafc';
}

// Show the flag form (scrolls down to it and fills in the question)
function showFlagForm(query) {
    const flagForm = document.getElementById('flag-form-section');
    const flagInput = document.getElementById('flag-question-input');
    if (flagForm) {
        flagForm.style.display = 'block';
        flagForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    if (flagInput) flagInput.value = query;
    document.getElementById('live-search-results').style.display = 'none';
}

// Show the submit answer form
function showAnswerForm(query) {
    const answerForm = document.getElementById('answer-form-section');
    const questionInput = document.getElementById('answer-question-input');
    if (answerForm) {
        answerForm.style.display = 'block';
        answerForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    if (questionInput) questionInput.value = query;
    document.getElementById('live-search-results').style.display = 'none';
}


// ============================================================
// 3. DISMISSIBLE ANNOUNCEMENT BAR
//    Each announcement has a close button
//    Dismissed state saved in sessionStorage (resets on new login)
// ============================================================
function initAnnouncementDismiss() {
    const annItems = document.querySelectorAll('.ann-item[data-ann-id]');

    annItems.forEach(function (item) {
        const annId = item.getAttribute('data-ann-id');

        // Check if already dismissed this session
        if (sessionStorage.getItem('ann_dismissed_' + annId)) {
            item.style.display = 'none';
            return;
        }

        // Add close button
        const closeBtn = document.createElement('button');
        closeBtn.innerHTML    = '✕';
        closeBtn.title        = 'Dismiss this announcement';
        closeBtn.style.cssText = `
            margin-left:auto; background:none; border:none;
            color:#92400e; font-size:1rem; cursor:pointer;
            padding:4px 8px; border-radius:4px; flex-shrink:0;
            opacity:0.6; line-height:1;
        `;
        closeBtn.addEventListener('mouseenter', function () { this.style.opacity = '1'; });
        closeBtn.addEventListener('mouseleave', function () { this.style.opacity = '0.6'; });

        closeBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            // Slide up animation
            item.style.transition  = 'all 0.3s ease';
            item.style.maxHeight   = item.offsetHeight + 'px';
            item.style.overflow    = 'hidden';
            setTimeout(function () {
                item.style.maxHeight  = '0';
                item.style.padding    = '0';
                item.style.opacity    = '0';
            }, 10);
            setTimeout(function () {
                item.style.display = 'none';
            }, 300);

            sessionStorage.setItem('ann_dismissed_' + annId, '1');
        });

        item.style.display = 'flex';
        item.appendChild(closeBtn);
    });
}


// ============================================================
// 4. STYLED DELETE CONFIRMATION MODAL
//    Replaces the ugly browser confirm() popup
//    All delete buttons with data-confirm attribute use this
// ============================================================
function initDeleteModals() {
    // Create modal HTML once and add to page
    const modal = document.createElement('div');
    modal.id = 'confirm-modal';
    modal.style.cssText = `
        display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5);
        z-index:9999; align-items:center; justify-content:center;
    `;
    modal.innerHTML = `
        <div style="background:white;border-radius:14px;padding:36px;max-width:420px;width:90%;
                    box-shadow:0 20px 60px rgba(0,0,0,0.3);text-align:center">
            <div style="font-size:2.5rem;margin-bottom:12px">⚠️</div>
            <h3 id="modal-title" style="font-size:1.15rem;color:#1a202c;margin-bottom:10px">Are you sure?</h3>
            <p  id="modal-msg"   style="font-size:0.92rem;color:#718096;margin-bottom:28px;line-height:1.6"></p>
            <div style="display:flex;gap:12px;justify-content:center">
                <button id="modal-cancel" class="btn btn-secondary" style="min-width:110px">Cancel</button>
                <button id="modal-confirm" class="btn btn-danger"   style="min-width:110px">Delete</button>
            </div>
        </div>`;
    document.body.appendChild(modal);

    let pendingForm = null;

    // Intercept all forms with data-confirm attribute
    document.addEventListener('submit', function (e) {
        const form = e.target;
        const msg  = form.getAttribute('data-confirm');
        if (!msg) return; // no confirmation needed

        e.preventDefault();
        pendingForm = form;

        document.getElementById('modal-msg').textContent = msg;
        modal.style.display = 'flex';
    });

    // Cancel button
    document.getElementById('modal-cancel').addEventListener('click', function () {
        modal.style.display = 'none';
        pendingForm = null;
    });

    // Confirm button — submit the original form
    document.getElementById('modal-confirm').addEventListener('click', function () {
        modal.style.display = 'none';
        if (pendingForm) {
            // Remove data-confirm so it does not loop
            pendingForm.removeAttribute('data-confirm');
            pendingForm.submit();
        }
    });

    // Close modal when clicking the dark backdrop
    modal.addEventListener('click', function (e) {
        if (e.target === modal) {
            modal.style.display = 'none';
            pendingForm = null;
        }
    });

    // Close on Escape key
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.style.display === 'flex') {
            modal.style.display = 'none';
            pendingForm = null;
        }
    });
}


// ============================================================
// 5. AUTO-REFRESH DASHBOARD COUNTS
//    Every 60 seconds, fetch latest counts and update stat cards
//    Only runs on dashboard pages
// ============================================================
function initDashboardRefresh() {
    const dashboardPage = document.getElementById('dashboard-stats');
    if (!dashboardPage) return;

    function refreshStats() {
        fetch('/includes/get_stats.php')
            .then(function (res) { return res.json(); })
            .then(function (data) {
                Object.keys(data).forEach(function (key) {
                    const el = document.getElementById('stat-' + key);
                    if (el) {
                        // Animate number change
                        el.style.transition = 'transform 0.2s';
                        el.style.transform  = 'scale(1.15)';
                        el.textContent      = data[key];
                        setTimeout(function () {
                            el.style.transform = 'scale(1)';
                        }, 200);
                    }
                });
            })
            .catch(function () {
                // Silent fail — stats just don't refresh
            });
    }

    // Refresh every 60 seconds
    setInterval(refreshStats, 60000);
}


// ============================================================
// 6. AJAX FORM SUBMIT — Flag and Answer forms
//    Submits without reloading the whole page
//    Shows success message inline
// ============================================================
function initAjaxForms() {
    handleAjaxForm('flag-ajax-form',   '/includes/submit_flag.php',   'flag-result');
    handleAjaxForm('answer-ajax-form', '/includes/submit_answer.php', 'answer-result');
}

function handleAjaxForm(formId, endpoint, resultId) {
    const form      = document.getElementById(formId);
    const resultBox = document.getElementById(resultId);
    if (!form || !resultBox) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        const submitBtn = form.querySelector('button[type=submit]');
        const origText  = submitBtn.textContent;
        submitBtn.disabled    = true;
        submitBtn.textContent = 'Submitting...';

        const formData = new FormData(form);

        fetch(endpoint, {
            method: 'POST',
            body:   formData,
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (data.success) {
                resultBox.innerHTML = `
                    <div class="alert alert-success" style="margin-top:12px">
                        ✅ ${escHtml(data.message)}
                    </div>`;
                form.reset();
                // Hide the form after success
                setTimeout(function () {
                    const section = form.closest('.card');
                    if (section) section.style.display = 'none';
                }, 2000);
            } else {
                resultBox.innerHTML = `
                    <div class="alert alert-error" style="margin-top:12px">
                        ⚠️ ${escHtml(data.message)}
                    </div>`;
            }
        })
        .catch(function () {
            resultBox.innerHTML = `
                <div class="alert alert-error" style="margin-top:12px">
                    ⚠️ Something went wrong. Please try again.
                </div>`;
        })
        .finally(function () {
            submitBtn.disabled    = false;
            submitBtn.textContent = origText;
        });
    });
}


// ============================================================
// 7. TINYMCE INITIALISATION
//    Only runs if TinyMCE script is loaded on the page
//    (admin/solutions.php includes the TinyMCE CDN script)
// ============================================================
function initTinyMCE() {
    if (typeof tinymce === 'undefined') return;

    tinymce.init({
        selector: '#answer',
        height: 380,
        plugins: 'lists link image table code wordcount emoticons',
        toolbar: [
            'undo redo | blocks | bold italic underline strikethrough',
            'bullist numlist | link image table emoticons | alignleft aligncenter | code'
        ].join(' | '),
        menubar: false,
        branding: false,
        promotion: false,
        statusbar: true,
        resize: true,
        content_style: 'body { font-family: Segoe UI, Arial, sans-serif; font-size: 16px; line-height: 1.7; color: #1a202c; }',
        images_upload_url: '/includes/upload_image.php',
        automatic_uploads: true,
        file_picker_types: 'image',
        // Make sure form submission includes TinyMCE content
        setup: function (editor) {
            editor.on('change', function () {
                editor.save(); // syncs TinyMCE content back to the textarea
            });
        }
    });
}


// ============================================================
// UTILITY FUNCTIONS
// ============================================================

// Safe HTML escape — prevents XSS in dynamically built HTML
function escHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g,  '&amp;')
        .replace(/</g,  '&lt;')
        .replace(/>/g,  '&gt;')
        .replace(/"/g,  '&quot;')
        .replace(/'/g,  '&#039;');
}

// Show a temporary toast notification at bottom of screen
function showToast(message, type) {
    type = type || 'success';
    const colors = {
        success: { bg: '#dcfce7', border: '#86efac', color: '#166534' },
        error:   { bg: '#fef2f2', border: '#fca5a5', color: '#991b1b' },
        info:    { bg: '#eff6ff', border: '#93c5fd', color: '#1e40af' },
    };
    const c = colors[type] || colors.success;

    const toast = document.createElement('div');
    toast.style.cssText = `
        position:fixed; bottom:24px; right:24px; z-index:99999;
        background:${c.bg}; border:1px solid ${c.border}; color:${c.color};
        padding:14px 20px; border-radius:10px; font-size:0.95rem;
        box-shadow:0 4px 20px rgba(0,0,0,0.12); max-width:320px;
        transform:translateY(80px); opacity:0;
        transition:transform 0.3s ease, opacity 0.3s ease;
    `;
    toast.textContent = message;
    document.body.appendChild(toast);

    // Animate in
    setTimeout(function () {
        toast.style.transform = 'translateY(0)';
        toast.style.opacity   = '1';
    }, 10);

    // Animate out and remove after 3.5 seconds
    setTimeout(function () {
        toast.style.transform = 'translateY(80px)';
        toast.style.opacity   = '0';
        setTimeout(function () { toast.remove(); }, 300);
    }, 3500);
}
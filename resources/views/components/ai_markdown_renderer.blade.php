@once
<style>
    .erp-ai-stepper {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin: 8px 0;
    }
    .erp-ai-step-row {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        line-height: 1.5;
    }
    .erp-ai-step-num {
        width: 22px;
        height: 22px;
        min-width: 22px;
        border-radius: 9999px;
        background: #dbeafe;
        color: #1d4ed8;
        font-weight: 800;
        font-size: 11px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-top: 1px;
    }
    .erp-ai-tip-banner {
        display: flex;
        align-items: center;
        gap: 9px;
        margin: 10px 0 6px;
        padding: 9px 12px;
        border-radius: 12px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #0f172a;
        font-size: 0.92em;
    }
    .erp-ai-tip-icon {
        width: 20px;
        height: 20px;
        min-width: 20px;
        border-radius: 9999px;
        background: #10b981;
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 10px;
    }
    .erp-ai-action-row {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 10px;
    }
    .erp-ai-action-btn {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 6px 13px;
        border-radius: 9999px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        color: #0f172a !important;
        font-weight: 600;
        font-size: 0.84em;
        text-decoration: none !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        transition: all 0.15s ease;
        cursor: pointer;
    }
    .erp-ai-action-btn:hover {
        background: #f8fafc;
        border-color: #60a5fa;
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(37, 99, 235, 0.12);
    }
    .erp-ai-action-btn.is-excel {
        background: #ecfdf5;
        border-color: #6ee7b7;
        color: #064e3b !important;
    }
    .erp-ai-action-btn.is-excel:hover {
        background: #d1fae5;
        border-color: #10b981;
    }
    .erp-ai-ul {
        margin: 6px 0 6px 18px;
        padding: 0;
        list-style-type: disc;
    }
    .erp-ai-ul li {
        margin-bottom: 3px;
    }

    /* Dark Mode Overrides for Shared Rich Renderer */
    #erp-floating-ai-popup.fai-dark .erp-ai-step-num,
    .ai-container:not(.light-mode) .erp-ai-step-num {
        background: rgba(59, 130, 246, 0.25);
        color: #93c5fd;
    }
    #erp-floating-ai-popup.fai-dark .erp-ai-tip-banner,
    .ai-container:not(.light-mode) .erp-ai-tip-banner {
        background: rgba(30, 58, 138, 0.35);
        border-color: rgba(96, 165, 250, 0.35);
        color: #e2e8f0;
    }
    #erp-floating-ai-popup.fai-dark .erp-ai-action-btn,
    .ai-container:not(.light-mode) .erp-ai-action-btn {
        background: rgba(30, 41, 59, 0.9);
        border-color: #475569;
        color: #f1f5f9 !important;
    }
    #erp-floating-ai-popup.fai-dark .erp-ai-action-btn.is-excel,
    .ai-container:not(.light-mode) .erp-ai-action-btn.is-excel {
        background: rgba(6, 78, 59, 0.55);
        border-color: rgba(52, 211, 153, 0.45);
        color: #d1fae5 !important;
    }
</style>
<script>
    window.erpAiEscapeHtml = function (str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    };

    window.erpAiFormatRichHtml = function (rawText) {
        const lines = window.erpAiEscapeHtml(rawText).split(/\r?\n/);
        const actionLinks = [];

        const formatInline = (lineText) => {
            let s = lineText
                .replace(/\[([^\]]+)\]\(((?:https?:\/\/[^\s)<]+)?\/school\/[A-Za-z0-9\-_\/.?=&;%+]+)\)/g, function (_m, label, url) {
                    const lower = (label + ' ' + url).toLowerCase();
                    const isExcel = lower.includes('excel') || lower.includes('xlsx') || lower.includes('report') || lower.includes('template') || lower.includes('download');
                    const icon = isExcel
                        ? '<i class="fa-solid fa-file-excel text-emerald-600"></i>'
                        : (lower.includes('student') || lower.includes('profile')
                            ? '<i class="fa-solid fa-graduation-cap text-blue-600"></i>'
                            : '<i class="fa-solid fa-book-open text-indigo-600"></i>');
                    const cls = isExcel ? 'erp-ai-action-btn is-excel' : 'erp-ai-action-btn';
                    const anchor = `<a href="${url}" class="${cls}">${icon}<span>${label.replace(/^[📥👥👩‍🏫🎓📊📖\s]+/u, '').trim() || label}</span></a>`;
                    actionLinks.push(anchor);
                    return '';
                })
                .replace(/(^|[\s(>])(\/school\/knowledge-base\/chatbot\/[A-Za-z0-9\-_\/.?=&;%+]+)/g, function (_m, pre, url) {
                    const anchor = `<a href="${url}" class="erp-ai-action-btn is-excel"><i class="fa-solid fa-file-excel text-emerald-600"></i><span>Download Excel (.xlsx)</span></a>`;
                    actionLinks.push(anchor);
                    return pre;
                })
                .replace(/`([^`]+)`/g, '<code>$1</code>')
                .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
                .replace(/\*(.*?)\*/g, '<em>$1</em>');
            return s.trim();
        };

        let html = '';
        let inOl = false;
        let inUl = false;

        const closeBlocks = () => {
            if (inOl) { html += '</div>'; inOl = false; }
            if (inUl) { html += '</ul>'; inUl = false; }
        };

        for (const rawLine of lines) {
            const trimmed = rawLine.trim();
            if (trimmed === '') {
                closeBlocks();
                continue;
            }

            const olMatch = trimmed.match(/^(\d+)\.\s+(.+)$/);
            const ulMatch = trimmed.match(/^[-•]\s+(.+)$/);
            const tipMatch = trimmed.match(/^(?:_?Tip:|💡|✅|You can also)\s*(.+)$/i);

            if (olMatch) {
                if (inUl) { html += '</ul>'; inUl = false; }
                if (!inOl) { html += '<div class="erp-ai-stepper">'; inOl = true; }
                const body = formatInline(olMatch[2]);
                if (body) {
                    html += `<div class="erp-ai-step-row"><span class="erp-ai-step-num">${olMatch[1]}</span><div class="flex-1 min-w-0">${body}</div></div>`;
                }
            } else if (ulMatch) {
                if (inOl) { html += '</div>'; inOl = false; }
                if (!inUl) { html += '<ul class="erp-ai-ul">'; inUl = true; }
                const body = formatInline(ulMatch[1]);
                if (body) {
                    html += `<li>${body}</li>`;
                }
            } else if (tipMatch) {
                closeBlocks();
                const cleanTip = formatInline(trimmed.replace(/^_+|_+$/g, ''));
                if (cleanTip) {
                    html += `<div class="erp-ai-tip-banner"><span class="erp-ai-tip-icon"><i class="fa-solid fa-check"></i></span><div class="flex-1 min-w-0">${cleanTip}</div></div>`;
                }
            } else {
                closeBlocks();
                const inline = formatInline(trimmed);
                if (inline) {
                    html += `<div style="margin-bottom:4px;">${inline}</div>`;
                }
            }
        }
        closeBlocks();

        if (actionLinks.length > 0) {
            html += `<div class="erp-ai-action-row">${actionLinks.join('')}</div>`;
        }

        return html || window.erpAiEscapeHtml(rawText);
    };
</script>
@endonce

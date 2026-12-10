/**
 * Curtiss POS Mobile - Day End Clean Report View PDF Generator & Native Share Engine
 * Renders a clean, card-based PDF matching the mobile report content view (#dayReportContent)
 * with zero app chrome (no top headers, date tabs, action buttons, nav bars, or print footers),
 * supporting instant native mobile file sharing via Web Share API.
 */
(function (global) {
    'use strict';

    const PAGE_W = 595.28;
    const PAGE_H = 841.89;
    const CARD_W = 475.0;
    const MARGIN_X = (PAGE_W - CARD_W) / 2;
    const MARGIN_TOP = 28;
    const MARGIN_BOTTOM = 28;
    const MAX_USABLE_H = PAGE_H - MARGIN_TOP - MARGIN_BOTTOM;
    const CARD_GAP = 11;
    const PAD_X = 16;

    const HELV_WIDTHS = {
        ' ': 0.278, '!': 0.278, '"': 0.355, '#': 0.556, '$': 0.556, '%': 0.889, '&': 0.667, "'": 0.191,
        '(': 0.333, ')': 0.333, '*': 0.389, '+': 0.584, ',': 0.278, '-': 0.333, '.': 0.278, '/': 0.278,
        '0': 0.556, '1': 0.556, '2': 0.556, '3': 0.556, '4': 0.556, '5': 0.556, '6': 0.556, '7': 0.556,
        '8': 0.556, '9': 0.556, ':': 0.278, ';': 0.278, '<': 0.584, '=': 0.584, '>': 0.584, '?': 0.556,
        '@': 1.015, 'A': 0.667, 'B': 0.667, 'C': 0.722, 'D': 0.722, 'E': 0.667, 'F': 0.611, 'G': 0.778,
        'H': 0.722, 'I': 0.278, 'J': 0.500, 'K': 0.667, 'L': 0.556, 'M': 0.833, 'N': 0.722, 'O': 0.778,
        'P': 0.667, 'Q': 0.778, 'R': 0.722, 'S': 0.667, 'T': 0.611, 'U': 0.722, 'V': 0.667, 'W': 0.944,
        'X': 0.667, 'Y': 0.667, 'Z': 0.611, '[': 0.278, '\\': 0.278, ']': 0.278, '^': 0.469, '_': 0.556,
        '`': 0.333, 'a': 0.556, 'b': 0.556, 'c': 0.500, 'd': 0.556, 'e': 0.556, 'f': 0.278, 'g': 0.556,
        'h': 0.556, 'i': 0.222, 'j': 0.222, 'k': 0.500, 'l': 0.222, 'm': 0.833, 'n': 0.556, 'o': 0.556,
        'p': 0.556, 'q': 0.556, 'r': 0.333, 's': 0.500, 't': 0.278, 'u': 0.556, 'v': 0.500, 'w': 0.722,
        'x': 0.500, 'y': 0.500, 'z': 0.500, '{': 0.334, '|': 0.260, '}': 0.334, '~': 0.584
    };

    const C = {
        pageBg:      [0.973, 0.980, 0.988],
        white:       [1.000, 1.000, 1.000],
        border:      [0.886, 0.910, 0.941],
        borderLight: [0.945, 0.961, 0.976],
        darkBg:      [0.059, 0.090, 0.165],
        darkDivider: [0.200, 0.255, 0.333],
        slate900:    [0.059, 0.090, 0.165],
        slate800:    [0.118, 0.161, 0.231],
        slate700:    [0.200, 0.255, 0.333],
        slate600:    [0.278, 0.333, 0.412],
        slate500:    [0.392, 0.455, 0.545],
        slate400:    [0.580, 0.639, 0.722],
        slate300:    [0.796, 0.835, 0.882],
        slate100:    [0.945, 0.961, 0.976],
        slate50:     [0.973, 0.980, 0.988],
        primaryDark: [0.008, 0.518, 0.780],
        success:     [0.086, 0.639, 0.290],
        successBg:   [0.863, 0.988, 0.906],
        successText: [0.082, 0.502, 0.239],
        danger:      [0.863, 0.149, 0.149],
        dangerBg:    [0.996, 0.949, 0.949],
        warning:     [0.851, 0.467, 0.024],
        greenOpen:   [0.133, 0.773, 0.369],
        slateClosed: [0.278, 0.333, 0.412],
        livePillBg:  [0.098, 0.240, 0.220],
        livePillTxt: [0.290, 0.871, 0.502],
        destBg:      [0.945, 0.961, 0.976],
        netSalesBg:  [0.965, 0.980, 1.000],
        subCardBg:   [0.984, 0.988, 0.992]
    };

    function sanitizeText(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/\u2022/g, '-')
            .replace(/\u2192/g, '->')
            .replace(/\u2014|\u2013/g, '-')
            .replace(/\u00d7/g, 'x')
            .replace(/[\u2018\u2019]/g, "'")
            .replace(/[\u201c\u201d]/g, '"')
            .replace(/[^\x20-\x7E]/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function sanitizeMultiline(str) {
        if (str === null || str === undefined) return [];
        return String(str).split(/\r?\n/).map(line => sanitizeText(line)).filter(Boolean);
    }

    function pdfEsc(str) {
        return str.replace(/\\/g, '\\\\').replace(/\(/g, '\\(').replace(/\)/g, '\\)');
    }

    function measureText(str, fontSize, fontKey) {
        if (fontKey === 'F3' || fontKey === 'F4') {
            return str.length * fontSize * 0.6;
        }
        const boldFactor = fontKey === 'F2' ? 1.05 : 1.0;
        let w = 0;
        for (let i = 0; i < str.length; i++) {
            w += (HELV_WIDTHS[str[i]] ?? 0.55);
        }
        return w * fontSize * boldFactor;
    }

    function wrapText(str, maxWidth, fontSize, fontKey) {
        const clean = sanitizeText(str);
        if (!clean) return [''];
        const words = clean.split(' ');
        const lines = [];
        let curr = '';
        for (let i = 0; i < words.length; i++) {
            const candidate = curr ? (curr + ' ' + words[i]) : words[i];
            if (measureText(candidate, fontSize, fontKey) <= maxWidth || !curr) {
                curr = candidate;
            } else {
                lines.push(curr);
                curr = words[i];
            }
        }
        if (curr) lines.push(curr);
        return lines;
    }

    function money(val) {
        const n = parseFloat(val || 0);
        return (isNaN(n) ? 0 : n).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function formatDt(dtStr) {
        if (!dtStr) return '-';
        const s = String(dtStr).trim();
        const m = s.match(/^(\d{4})-(\d{2})-(\d{2})\s+(\d{2}):(\d{2})/);
        if (!m) return sanitizeText(s);
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        const mon = months[Math.max(0, parseInt(m[2], 10) - 1)] || m[2];
        return `${parseInt(m[3], 10)} ${mon} ${m[1]}, ${m[4]}:${m[5]}`;
    }

    function fmtSource(s) {
        return String(s || 'Cash Drawer').replace(/_/g, ' ').replace(/\b\w/g, ch => ch.toUpperCase());
    }

    function roundRectPath(x, yb, w, h, r) {
        const rr = Math.max(0, Math.min(r, w / 2, h / 2));
        if (rr < 0.1) {
            return `${x.toFixed(2)} ${yb.toFixed(2)} ${w.toFixed(2)} ${h.toFixed(2)} re`;
        }
        const k = 0.55228475 * rr;
        const xt = x + w;
        const yt = yb + h;
        return [
            `${(x + rr).toFixed(2)} ${yb.toFixed(2)} m`,
            `${(xt - rr).toFixed(2)} ${yb.toFixed(2)} l`,
            `${(xt - rr + k).toFixed(2)} ${yb.toFixed(2)} ${xt.toFixed(2)} ${(yb + rr - k).toFixed(2)} ${xt.toFixed(2)} ${(yb + rr).toFixed(2)} c`,
            `${xt.toFixed(2)} ${(yt - rr).toFixed(2)} l`,
            `${xt.toFixed(2)} ${(yt - rr + k).toFixed(2)} ${(xt - rr + k).toFixed(2)} ${yt.toFixed(2)} ${(xt - rr).toFixed(2)} ${yt.toFixed(2)} c`,
            `${(x + rr).toFixed(2)} ${yt.toFixed(2)} l`,
            `${(x + rr - k).toFixed(2)} ${yt.toFixed(2)} ${x.toFixed(2)} ${(yt - rr + k).toFixed(2)} ${x.toFixed(2)} ${(yt - rr).toFixed(2)} c`,
            `${x.toFixed(2)} ${(yb + rr).toFixed(2)} l`,
            `${x.toFixed(2)} ${(yb + rr - k).toFixed(2)} ${(x + rr - k).toFixed(2)} ${yb.toFixed(2)} ${(x + rr).toFixed(2)} ${yb.toFixed(2)} c`,
            'h'
        ].join(' ');
    }

    function opFillRoundRect(x, yb, w, h, r, fillRgb, strokeRgb, strokeW) {
        let out = 'q ';
        out += `${fillRgb[0].toFixed(3)} ${fillRgb[1].toFixed(3)} ${fillRgb[2].toFixed(3)} rg `;
        if (strokeRgb) {
            out += `${(strokeW || 0.75).toFixed(2)} w ${strokeRgb[0].toFixed(3)} ${strokeRgb[1].toFixed(3)} ${strokeRgb[2].toFixed(3)} RG `;
        }
        out += roundRectPath(x, yb, w, h, r) + (strokeRgb ? ' B Q' : ' f Q');
        return out;
    }

    function opText(text, x, yPos, fontKey, fontSize, rgb) {
        const safe = sanitizeText(text);
        if (!safe) return '';
        const col = rgb || C.slate900;
        return `BT /${fontKey} ${fontSize.toFixed(2)} Tf ${col[0].toFixed(3)} ${col[1].toFixed(3)} ${col[2].toFixed(3)} rg ${x.toFixed(2)} ${yPos.toFixed(2)} Td (${pdfEsc(safe)}) Tj ET`;
    }

    function opTextRight(text, rightX, yPos, fontKey, fontSize, rgb) {
        const safe = sanitizeText(text);
        if (!safe) return '';
        const w = measureText(safe, fontSize, fontKey);
        return opText(safe, rightX - w, yPos, fontKey, fontSize, rgb);
    }

    function opLine(x1, y1, x2, y2, width, rgb, dashed) {
        const col = rgb || C.borderLight;
        const dash = dashed ? '[3 2.5] 0 d' : '[] 0 d';
        return `q ${width.toFixed(2)} w ${dash} ${col[0].toFixed(3)} ${col[1].toFixed(3)} ${col[2].toFixed(3)} RG ${x1.toFixed(2)} ${y1.toFixed(2)} m ${x2.toFixed(2)} ${y2.toFixed(2)} l S Q`;
    }

    function measurePillW(text, fontSize, padH) {
        const safe = sanitizeText(text);
        return measureText(safe, fontSize, 'F2') + (padH || 14);
    }

    function opPill(text, xLeft, yb, h, bgRgb, txtRgb, fontSize, padH) {
        const safe = sanitizeText(text);
        const fs = fontSize || 7.8;
        const ph = padH || 14;
        const pw = measureText(safe, fs, 'F2') + ph;
        const tw = measureText(safe, fs, 'F2');
        const tx = xLeft + (pw - tw) / 2;
        const ty = yb + (h - fs * 0.72) / 2;
        return opFillRoundRect(xLeft, yb, pw, h, h / 2, bgRgb, null, 0) + '\n' + opText(safe, tx, ty, 'F2', fs, txtRgb);
    }

    /**
     * Builds the clean card-based Day End PDF document matching the on-page report cards.
     */
    function buildPdfDocument(reportData) {
        const bday = reportData.business_day || {};
        const branchInfo = reportData.branch_info || {};
        const sales = reportData.sales_summary || {};
        const drawer = reportData.drawer_summary || {};
        const custColl = reportData.customer_collections || {};
        const suppPmts = reportData.supplier_payments || {};
        const empAdv = reportData.employee_advances || {};
        const pettyExp = reportData.petty_cash_expenses || {};
        const pettyReimb = reportData.petty_cash_reimbursements || {};
        const genExp = reportData.general_expenses || {};
        const payroll = reportData.payroll_payments || {};
        const refunds = reportData.refunds || {};
        const manualMov = reportData.manual_movements || {};
        const cardSum = reportData.card_machine_summary || {};
        const cardMachines = cardSum.machines || [];
        const transfers = reportData.closing_transfers || [];
        const denoms = reportData.denominations || null;

        const isClosed = (bday.status === 'closed');
        const isLive = (!isClosed && !!reportData.is_active_day);

        // Multi-page stream collector with clean #f8fafc canvas backdrop
        const pages = [];
        let pageOps = [];
        let curY = PAGE_H - MARGIN_TOP;

        function initPage() {
            pageOps = [
                `q ${C.pageBg[0].toFixed(3)} ${C.pageBg[1].toFixed(3)} ${C.pageBg[2].toFixed(3)} rg 0.00 0.00 ${PAGE_W.toFixed(2)} ${PAGE_H.toFixed(2)} re f Q`
            ];
            curY = PAGE_H - MARGIN_TOP;
        }

        function startNewPage() {
            if (pageOps.length > 1) pages.push(pageOps);
            initPage();
        }

        initPage();

        // Card-building helpers: create logical "blocks" (rows/subheaders/spacers) inside a card
        // so cards draw crisp white rounded containers and cleanly split onto a continuation card if needed.
        function renderCard(headerOpts, blocks, cardStyle) {
            if (!blocks || blocks.length === 0) return;
            const style = cardStyle || { bg: C.white, border: C.border, radius: 10, topPad: 13, bottomPad: 11 };

            function calcHeaderH(isCont) {
                if (!headerOpts || !headerOpts.title) return 0;
                return isCont ? 22 : 24;
            }

            // Try to keep an entire modest card together on current page if it fits cleanly
            const fullContentH = blocks.reduce((acc, b) => acc + b.h, 0);
            const fullH = style.topPad + calcHeaderH(false) + fullContentH + style.bottomPad;

            if (curY - fullH < MARGIN_BOTTOM && fullH <= MAX_USABLE_H && curY < PAGE_H - MARGIN_TOP - 1) {
                startNewPage();
            }

            let idx = 0;
            let isCont = false;
            while (idx < blocks.length) {
                const hdrH = calcHeaderH(isCont);
                const availH = curY - MARGIN_BOTTOM;
                // If even header + first block doesn't fit on current page, push to next page first
                const minNeeded = style.topPad + hdrH + blocks[idx].h + style.bottomPad;
                if (minNeeded > availH && curY < PAGE_H - MARGIN_TOP - 1) {
                    startNewPage();
                }

                const sliceAvail = (curY - MARGIN_BOTTOM) - style.topPad - hdrH - style.bottomPad;
                const chunk = [];
                let chunkH = 0;
                while (idx < blocks.length) {
                    const b = blocks[idx];
                    if (chunk.length > 0 && chunkH + b.h > sliceAvail) break;
                    chunk.push(b);
                    chunkH += b.h;
                    idx++;
                }

                const thisCardH = style.topPad + hdrH + chunkH + style.bottomPad;
                const cardTopY = curY;
                const cardBotY = cardTopY - thisCardH;

                // Draw card background + border
                pageOps.push(opFillRoundRect(MARGIN_X, cardBotY, CARD_W, thisCardH, style.radius, style.bg, style.border, 0.75));

                // Draw card header
                let rowTopY = cardTopY - style.topPad;
                if (headerOpts && headerOpts.title) {
                    const titleStr = isCont ? (headerOpts.title + ' (cont.)') : headerOpts.title;
                    pageOps.push(opText(titleStr, MARGIN_X + PAD_X, rowTopY - 10, 'F2', 11.2, C.slate900));
                    if (!isCont && headerOpts.badge) {
                        const bd = headerOpts.badge;
                        const pw = measurePillW(bd.text, 7.6, 14);
                        pageOps.push(opPill(bd.text, MARGIN_X + CARD_W - PAD_X - pw, rowTopY - 13, 15, bd.bg, bd.color, 7.6, 14));
                    }
                    rowTopY -= hdrH;
                }

                // Render chunk blocks
                chunk.forEach(b => {
                    b.draw(pageOps, rowTopY);
                    rowTopY -= b.h;
                });

                curY = cardBotY - CARD_GAP;
                isCont = true;
            }
        }

        // Block factory helpers for white cards
        function blkSubheader(text, topMargin) {
            const tm = topMargin ?? 8;
            return {
                h: tm + 13,
                draw(out, topY) {
                    out.push(opText(String(text).toUpperCase(), MARGIN_X + PAD_X, topY - tm - 8, 'F2', 7.8, C.slate400));
                }
            };
        }

        function blkKvRow(label, value, opts) {
            const o = opts || {};
            const fs = o.fontSize || 9.0;
            const indent = o.indent || 0;
            const fKey = o.bold ? 'F2' : 'F1';
            const vfKey = o.bold ? 'F2' : 'F1';
            const cleanVal = sanitizeText(value);
            const valW = Math.max(82, measureText(cleanVal, fs, vfKey) + 12);
            const lblMaxW = CARD_W - PAD_X * 2 - indent - valW - 10;
            const lines = wrapText(label, lblMaxW, fs, fKey);
            const textH = lines.length * (fs + 2.6);
            const h = Math.max(18, textH + 7) + (o.marginTop || 0) + (o.marginBottom || 0);

            return {
                h,
                draw(out, topY) {
                    const boxTop = topY - (o.marginTop || 0);
                    const boxH = h - (o.marginTop || 0) - (o.marginBottom || 0);
                    const boxBot = boxTop - boxH;
                    if (o.bg) {
                        out.push(opFillRoundRect(MARGIN_X + PAD_X - 4, boxBot + 1, CARD_W - (PAD_X - 4) * 2, boxH - 2, 4, o.bg, null, 0));
                    }
                    if (o.topRule) {
                        out.push(opLine(MARGIN_X + PAD_X, boxTop, MARGIN_X + CARD_W - PAD_X, boxTop, o.dashed ? 0.65 : 0.75, C.border, !!o.dashed));
                    }
                    const firstBaseline = boxTop - Math.max(12, (boxH - textH) / 2 + fs * 0.78);
                    const lblCol = o.labelColor || (o.bold ? C.slate900 : C.slate600);
                    const valCol = o.valueColor || (o.bold ? C.slate900 : C.slate900);
                    lines.forEach((ln, i) => {
                        out.push(opText(ln, MARGIN_X + PAD_X + indent, firstBaseline - i * (fs + 2.6), fKey, fs, lblCol));
                    });
                    if (cleanVal) {
                        out.push(opTextRight(cleanVal, MARGIN_X + CARD_W - PAD_X, firstBaseline, vfKey, fs, valCol));
                    }
                    if (o.bottomRule) {
                        out.push(opLine(MARGIN_X + PAD_X, boxBot, MARGIN_X + CARD_W - PAD_X, boxBot, o.dashed ? 0.65 : 0.55, C.borderLight, !!o.dashed));
                    }
                }
            };
        }

        function blkItemRow(primary, sub, rightVal, valColor, showDivider) {
            const pLines = wrapText(primary, CARD_W - PAD_X * 2 - 125, 8.7, 'F2');
            const sLines = sub ? wrapText(sub, CARD_W - PAD_X * 2 - 125, 7.8, 'F1') : [];
            const contentH = pLines.length * 11 + (sLines.length ? sLines.length * 9.5 + 1 : 0);
            const h = contentH + 9;
            return {
                h,
                draw(out, topY) {
                    let yy = topY - 11;
                    pLines.forEach((ln, i) => {
                        out.push(opText(ln, MARGIN_X + PAD_X + 8, yy - i * 11, 'F2', 8.7, C.slate800));
                    });
                    if (rightVal) {
                        out.push(opTextRight(rightVal, MARGIN_X + CARD_W - PAD_X - 8, yy, 'F2', 8.7, valColor || C.slate900));
                    }
                    yy -= pLines.length * 11;
                    sLines.forEach((ln, i) => {
                        out.push(opText(ln, MARGIN_X + PAD_X + 8, yy - i * 9.5, 'F1', 7.8, C.slate500));
                    });
                    if (showDivider !== false) {
                        out.push(opLine(MARGIN_X + PAD_X + 8, topY - h + 1, MARGIN_X + CARD_W - PAD_X - 8, topY - h + 1, 0.5, C.borderLight, false));
                    }
                }
            };
        }

        // ────────────────── CARD 1: DARK EXECUTIVE SUMMARY CARD ──────────────────
        (function renderHeroCard() {
            const compName = branchInfo.company_name || '';
            const branchSub = (branchInfo.branch_name || bday.branch_name || '') +
                (branchInfo.branch_code || bday.branch_code ? ' (' + (branchInfo.branch_code || bday.branch_code) + ')' : '');
            const branchAddr = branchInfo.branch_address || '';
            const contactParts = [];
            if (branchInfo.branch_phone) contactParts.push('Tel: ' + branchInfo.branch_phone);
            if (branchInfo.company_whatsapp) contactParts.push('WA: ' + branchInfo.company_whatsapp);
            if (branchInfo.company_website) contactParts.push(branchInfo.company_website);
            const contactLine = contactParts.join(' - ');

            const headlineAmt = isClosed
                ? parseFloat(bday.actual_cash !== null && bday.actual_cash !== undefined ? bday.actual_cash : (drawer.expected_cash || 0))
                : parseFloat(drawer.expected_cash || bday.opening_cash || 0);
            const headlineSub = isClosed ? 'Final Counted Cash' : 'Current Expected Drawer Cash';

            const metaRows = 2 + (isClosed && bday.closed_at ? 1 : 0);
            let h = 15; // top pad
            h += 18;    // REGISTER STATUS + OPEN pill row
            if (compName || branchSub) {
                h += 5;
                if (compName) h += 13;
                if (branchSub) h += 11;
                if (branchAddr) h += 11;
                if (contactLine) h += 11;
                h += 6;
            } else {
                h += 6;
            }
            h += 24; // LKR XX,XXX.XX
            h += 14; // Current Expected Drawer Cash
            h += 12; // divider spacing
            h += metaRows * 15;
            h += 10; // bottom pad

            const cardTop = curY;
            const cardBot = cardTop - h;
            pageOps.push(opFillRoundRect(MARGIN_X, cardBot, CARD_W, h, 12, C.darkBg, null, 0));

            let cy = cardTop - 18;
            // Top bar: REGISTER STATUS + LIVE + OPEN/CLOSED pill
            pageOps.push(opText('REGISTER STATUS', MARGIN_X + PAD_X, cy, 'F2', 8.2, C.slate400));
            if (isLive) {
                const regW = measureText('REGISTER STATUS', 8.2, 'F2');
                pageOps.push(opPill('LIVE', MARGIN_X + PAD_X + regW + 8, cy - 2.5, 13, C.livePillBg, C.livePillTxt, 7.0, 10));
            }
            const statusText = isClosed ? 'CLOSED' : 'OPEN';
            const statusBg = isClosed ? C.slateClosed : C.greenOpen;
            const sPw = measurePillW(statusText, 7.6, 14);
            pageOps.push(opPill(statusText, MARGIN_X + CARD_W - PAD_X - sPw, cy - 3.5, 15, statusBg, C.white, 7.6, 14));
            cy -= 16;

            // Company & Branch Info
            if (compName || branchSub) {
                cy -= 3;
                if (compName) {
                    pageOps.push(opText(compName, MARGIN_X + PAD_X, cy, 'F2', 10.2, C.white));
                    cy -= 13;
                }
                if (branchSub) {
                    pageOps.push(opText(branchSub, MARGIN_X + PAD_X, cy, 'F1', 8.8, C.slate300));
                    cy -= 11;
                }
                if (branchAddr) {
                    pageOps.push(opText(branchAddr, MARGIN_X + PAD_X, cy, 'F1', 8.0, C.slate400));
                    cy -= 11;
                }
                if (contactLine) {
                    pageOps.push(opText(contactLine, MARGIN_X + PAD_X, cy, 'F1', 8.0, C.slate400));
                    cy -= 11;
                }
                cy -= 6;
            } else {
                cy -= 6;
            }

            // Headline Amount
            cy -= 12;
            pageOps.push(opText('LKR ' + money(headlineAmt), MARGIN_X + PAD_X, cy, 'F2', 20.0, C.white));
            cy -= 14;
            pageOps.push(opText(headlineSub, MARGIN_X + PAD_X, cy, 'F1', 8.8, C.slate300));
            cy -= 10;

            // Divider
            pageOps.push(opLine(MARGIN_X + PAD_X, cy, MARGIN_X + CARD_W - PAD_X, cy, 0.6, C.darkDivider, false));
            cy -= 14;

            // 2-column grid metadata
            const col2X = MARGIN_X + CARD_W / 2 + 6;
            function drawMetaPair(lbl, val, x) {
                pageOps.push(opText(lbl, x, cy, 'F1', 8.5, C.slate300));
                const lw = measureText(lbl + ' ', 8.5, 'F1');
                pageOps.push(opText(val, x + lw, cy, 'F2', 8.5, C.white));
            }
            drawMetaPair('Date:', bday.business_date || '-', MARGIN_X + PAD_X);
            drawMetaPair('ID:', '#' + (bday.id || '-'), col2X);
            cy -= 15;
            drawMetaPair('Opened:', formatDt(bday.opened_at), MARGIN_X + PAD_X);
            drawMetaPair('Opener:', bday.opener_full_name || bday.opener_name || 'Cashier', col2X);
            if (isClosed && bday.closed_at) {
                cy -= 15;
                drawMetaPair('Closed:', formatDt(bday.closed_at), MARGIN_X + PAD_X);
                drawMetaPair('Closer:', bday.closer_full_name || bday.closer_name || 'Staff', col2X);
            }

            curY = cardBot - CARD_GAP;
        })();

        // ────────────────── CARD 2: CASH RECONCILIATION ──────────────────
        (function renderCashReconciliationCard() {
            const openCash = parseFloat(drawer.opening_cash ?? bday.opening_cash ?? 0);
            const cashSales = parseFloat(drawer.pos_cash_sales ?? sales.cash_sales ?? 0);
            const custColCash = parseFloat(drawer.customer_cash_collections || 0);
            const supCashRef = parseFloat(drawer.supplier_cash_refunds || 0);
            const manCashIn = parseFloat(drawer.manual_cash_in || 0);
            const overageAdj = parseFloat(drawer.overage_adjustments || bday.overage_amount || 0);
            const totalIn = parseFloat(drawer.total_cash_in || 0);

            const cashRefunds = parseFloat(drawer.cash_refunds || 0);
            const supCash = parseFloat(drawer.supplier_cash_payments || 0);
            const empCash = parseFloat(drawer.employee_advances || 0);
            const salCash = parseFloat(drawer.salary_payments || 0);
            const pettyReim = parseFloat(drawer.petty_cash_reimbursements || 0);
            const drawExp = parseFloat(drawer.drawer_expenses || 0);
            const manOut = parseFloat(drawer.manual_cash_out || 0);
            const shortAdj = parseFloat(drawer.shortage_adjustments || bday.shortage_amount || 0);
            const totalOut = parseFloat(drawer.total_cash_out || 0);

            const totalExpDrawer = parseFloat(drawer.expected_cash || 0);
            const retainedFloat = parseFloat(bday.retained_cash || drawer.opening_cash || 20000);
            const netExpectedExcl = parseFloat(
                bday.expected_cash !== null && bday.expected_cash !== undefined
                    ? bday.expected_cash
                    : (totalExpDrawer - retainedFloat)
            );
            const actualCounted = parseFloat(
                bday.actual_cash !== null && bday.actual_cash !== undefined
                    ? bday.actual_cash
                    : totalExpDrawer
            );

            let varianceBadge = { text: 'Day In Progress', bg: C.slate100, color: C.slate600 };
            let varianceStr = 'Calculated at closing';
            let varianceCol = C.slate800;

            if (isClosed && bday.actual_cash !== null && bday.actual_cash !== undefined) {
                const diff = actualCounted - netExpectedExcl;
                if (diff > 0.009) {
                    varianceBadge = { text: '+ Surplus', bg: C.successBg, color: C.successText };
                    varianceStr = '+ LKR ' + money(diff) + ' Surplus';
                    varianceCol = C.success;
                } else if (diff < -0.009) {
                    varianceBadge = { text: '- Shortage', bg: C.dangerBg, color: C.danger };
                    varianceStr = '- LKR ' + money(Math.abs(diff)) + ' Shortage';
                    varianceCol = C.danger;
                } else {
                    varianceBadge = { text: 'Balanced', bg: C.slate100, color: C.slate600 };
                    varianceStr = 'Exact (0.00)';
                }
            }

            const blocks = [];
            blocks.push(blkSubheader('Cash Inflows', 4));
            blocks.push(blkKvRow('- Opening Float:', 'LKR ' + money(openCash), { bottomRule: true }));
            blocks.push(blkKvRow('- POS Cash Sales:', 'LKR ' + money(cashSales), { bottomRule: true, valueColor: C.success }));
            if (custColCash > 0) blocks.push(blkKvRow('- Customer Credit Collections:', 'LKR ' + money(custColCash), { bottomRule: true }));
            if (supCashRef > 0) blocks.push(blkKvRow('- Supplier Cash Refunds:', 'LKR ' + money(supCashRef), { bottomRule: true }));
            if (manCashIn > 0) blocks.push(blkKvRow('- Manual Float Add (Cash In):', 'LKR ' + money(manCashIn), { bottomRule: true }));
            if (overageAdj > 0) blocks.push(blkKvRow('- Cash Overage Adjustments:', 'LKR ' + money(overageAdj), { bottomRule: true }));
            blocks.push(blkKvRow('Total Cash Inflows:', 'LKR ' + money(totalIn), { bold: true, bg: C.slate50, marginTop: 2 }));

            blocks.push(blkSubheader('Cash Outflows', 10));
            if (cashRefunds > 0) blocks.push(blkKvRow('- Cash Returns / Refunds:', '- LKR ' + money(cashRefunds), { bottomRule: true, valueColor: C.danger }));
            if (supCash > 0) blocks.push(blkKvRow('- Supplier Cash Payments:', '- LKR ' + money(supCash), { bottomRule: true, valueColor: C.danger }));
            if (empCash > 0) blocks.push(blkKvRow('- Employee Cash Advances:', '- LKR ' + money(empCash), { bottomRule: true, valueColor: C.danger }));
            if (salCash > 0) blocks.push(blkKvRow('- Salary Cash Payments:', '- LKR ' + money(salCash), { bottomRule: true, valueColor: C.danger }));
            if (pettyReim > 0) blocks.push(blkKvRow('- Petty Cash Drawer Reimbursements:', '- LKR ' + money(pettyReim), { bottomRule: true, valueColor: C.danger }));
            if (drawExp > 0) blocks.push(blkKvRow('- Direct Drawer Expenses:', '- LKR ' + money(drawExp), { bottomRule: true, valueColor: C.danger }));
            if (manOut > 0) blocks.push(blkKvRow('- Manual Float Payout (Cash Out):', '- LKR ' + money(manOut), { bottomRule: true, valueColor: C.danger }));
            if (shortAdj > 0) blocks.push(blkKvRow('- Shortage Adjustments:', '- LKR ' + money(shortAdj), { bottomRule: true, valueColor: C.danger }));
            blocks.push(blkKvRow('Total Cash Outflows:', '- LKR ' + money(totalOut), {
                bold: true,
                bg: C.dangerBg,
                labelColor: C.danger,
                valueColor: C.danger,
                marginTop: 2
            }));

            blocks.push(blkKvRow('Total Cash in Register:', 'LKR ' + money(totalExpDrawer), {
                bold: true,
                topRule: true,
                marginTop: 8,
                valueColor: C.primaryDark
            }));
            blocks.push(blkKvRow('- Retained Opening Float:', 'LKR ' + money(retainedFloat), {}));
            blocks.push(blkKvRow('- Net Expected Cash (Excl. Float):', 'LKR ' + money(netExpectedExcl), { bold: true }));
            blocks.push(blkKvRow('Actual Counted Cash:', 'LKR ' + money(actualCounted), {
                bold: true,
                fontSize: 9.6,
                topRule: true,
                dashed: true,
                marginTop: 4
            }));
            blocks.push(blkKvRow('Variance (Counted vs Expected):', varianceStr, {
                bold: true,
                labelColor: C.slate800,
                valueColor: varianceCol
            }));

            if (isClosed && bday.cash_to_deposit !== null && bday.cash_to_deposit !== undefined) {
                blocks.push(blkKvRow('Retained Float Next Day:', 'LKR ' + money(bday.retained_cash || 0), { topRule: true, marginTop: 4 }));
                blocks.push(blkKvRow('CASH TO DEPOSIT / TRANSFERS:', 'LKR ' + money(bday.cash_to_deposit || 0), {
                    bold: true,
                    valueColor: C.primaryDark
                }));
            }

            if (transfers.length > 0 || (bday.cash_to_deposit && parseFloat(bday.cash_to_deposit) > 0)) {
                const tRows = [];
                if (transfers.length > 0) {
                    transfers.forEach(t => {
                        let lbl = 'Petty Cash (1015)';
                        if (t.destination_type === 'safe') lbl = 'Main Safe (1010)';
                        else if (t.destination_type === 'bank') {
                            const accSuffix = t.account_number ? ' (' + String(t.account_number).slice(-4) + ')' : '';
                            lbl = 'Bank: ' + (t.bank_name || 'Bank') + accSuffix;
                        }
                        tRows.push(['- ' + lbl + ':', 'LKR ' + money(t.amount)]);
                    });
                } else if (bday.cash_to_deposit) {
                    tRows.push(['- Deposit / Safe:', 'LKR ' + money(bday.cash_to_deposit)]);
                }
                const boxH = 26 + tRows.length * 14;
                blocks.push({
                    h: boxH + 8,
                    draw(out, topY) {
                        const bxTop = topY - 6;
                        const bxBot = bxTop - boxH;
                        out.push(opFillRoundRect(MARGIN_X + PAD_X, bxBot, CARD_W - PAD_X * 2, boxH, 6, C.destBg, null, 0));
                        let yy = bxTop - 14;
                        out.push(opText('CASH ALLOCATION & DESTINATION ACCOUNTS', MARGIN_X + PAD_X + 10, yy, 'F2', 7.6, C.slate600));
                        yy -= 14;
                        tRows.forEach(([l, v]) => {
                            out.push(opText(l, MARGIN_X + PAD_X + 10, yy, 'F1', 8.5, C.slate700));
                            out.push(opTextRight(v, MARGIN_X + CARD_W - PAD_X - 10, yy, 'F2', 8.5, C.slate900));
                            yy -= 14;
                        });
                    }
                });
            }

            renderCard({ title: 'Cash Reconciliation', badge: varianceBadge }, blocks);
        })();

        // ────────────────── CARD 3: DAILY SALES & PROFITABILITY ──────────────────
        (function renderSalesProfitabilityCard() {
            const invCount = parseInt(sales.total_sales_count || 0, 10);
            const itemsSold = parseFloat(sales.total_items_sold || 0);
            const grossSales = parseFloat(sales.gross_sales || 0);
            const totalDisc = parseFloat(sales.total_discount || 0);
            const promoDisc = parseFloat(sales.promo_discount || 0);
            const manualDisc = parseFloat(sales.manual_discount || 0);
            const netSales = parseFloat(sales.net_sales || 0);
            const totalCogs = parseFloat(sales.total_cogs || 0);
            const grossProfit = parseFloat(sales.gross_profit || 0);
            const marginPct = parseFloat(sales.gross_margin_pct || 0);

            const blocks = [];
            blocks.push({
                h: 48,
                draw(out, topY) {
                    const boxW = (CARD_W - PAD_X * 2 - 8) / 2;
                    const boxTop = topY - 2;
                    const boxBot = boxTop - 38;
                    const x1 = MARGIN_X + PAD_X;
                    const x2 = x1 + boxW + 8;

                    out.push(opFillRoundRect(x1, boxBot, boxW, 38, 6, C.slate50, null, 0));
                    out.push(opText('Completed Invoices', x1 + 10, boxTop - 13, 'F1', 7.8, C.slate500));
                    out.push(opText(String(invCount), x1 + 10, boxTop - 29, 'F2', 12.0, C.slate900));

                    out.push(opFillRoundRect(x2, boxBot, boxW, 38, 6, C.slate50, null, 0));
                    out.push(opText('Items Sold', x2 + 10, boxTop - 13, 'F1', 7.8, C.slate500));
                    out.push(opText(money(itemsSold), x2 + 10, boxTop - 29, 'F2', 12.0, C.slate900));
                }
            });

            blocks.push(blkKvRow('Gross Sales:', 'LKR ' + money(grossSales), { bottomRule: true }));
            blocks.push(blkKvRow('- Total Discounts:', '- LKR ' + money(totalDisc), { bottomRule: true, valueColor: C.danger }));
            if (promoDisc > 0) blocks.push(blkKvRow('- Auto / Promo Discounts:', 'LKR ' + money(promoDisc), { indent: 10, fontSize: 8.3, bottomRule: true }));
            if (manualDisc > 0) blocks.push(blkKvRow('- Manual Discounts:', 'LKR ' + money(manualDisc), { indent: 10, fontSize: 8.3, bottomRule: true }));
            blocks.push(blkKvRow('NET SALES:', 'LKR ' + money(netSales), {
                bold: true,
                topRule: true,
                bottomRule: true,
                dashed: true,
                bg: C.netSalesBg,
                valueColor: C.primaryDark,
                marginTop: 2,
                marginBottom: 2
            }));
            const canViewProfit = (reportData && reportData.can_view_profit !== false) && sales.total_cogs !== undefined;
            if (canViewProfit) {
                blocks.push(blkKvRow('Cost of Goods Sold (COGS):', 'LKR ' + money(totalCogs), { bottomRule: true }));
                blocks.push(blkKvRow('GROSS PROFIT:', (grossProfit < 0 ? '-' : '') + 'LKR ' + money(Math.abs(grossProfit)), {
                    bold: true,
                    labelColor: grossProfit >= 0 ? C.success : C.danger,
                    valueColor: grossProfit >= 0 ? C.success : C.danger,
                    marginTop: 2
                }));
                blocks.push(blkKvRow('Gross Profit Margin:', marginPct.toFixed(2) + '%', { bold: true }));
            }

            renderCard({ title: canViewProfit ? 'Daily Sales & Profitability' : 'Daily Sales Summary' }, blocks);
        })();

        // ────────────────── CARD 4: SALES REVENUE BY METHOD ──────────────────
        (function renderPaymentMethodsCard() {
            const methods = [
                ['Cash Sales:', sales.cash_sales],
                ['Card Machine Sales:', sales.card_sales],
                ['Credit Sales (On Account):', sales.credit_sales],
                ['Bank / Cheque Sales:', sales.bank_sales],
                ['Return Credit Notes Redeemed:', sales.credit_note_sales],
                ['Gift Vouchers Redeemed:', sales.voucher_sales],
                ['Koko BNPL Sales:', sales.koko_sales]
            ];
            const blocks = [];
            methods.forEach(([lbl, val]) => {
                const n = parseFloat(val || 0);
                if (n > 0) {
                    blocks.push(blkKvRow(lbl, 'LKR ' + money(n), { bottomRule: true }));
                }
            });
            if (blocks.length === 0) {
                blocks.push({
                    h: 24,
                    draw(out, topY) {
                        out.push(opText('No sales transactions for this day', MARGIN_X + CARD_W / 2 - 72, topY - 14, 'F1', 8.5, C.slate400));
                    }
                });
            }
            renderCard({ title: 'Sales Revenue by Method' }, blocks);
        })();

        // ────────────────── CARD 5: CARD MACHINE SETTLEMENTS ──────────────────
        (function renderCardMachinesCard() {
            const blocks = [];
            const cardSales = parseFloat(sales.card_sales || 0);
            if (cardMachines.length > 0) {
                cardMachines.forEach(m => {
                    const name = (m.machine_name || 'Terminal') + ' (' + (m.terminal_id || 'TID') + ')';
                    const feePct = parseFloat(m.fee_percentage || 0).toFixed(2);
                    const accSuf = m.account_number ? ' (' + String(m.account_number).slice(-4) + ')' : '';
                    const sub = 'Bank: ' + (m.bank_name || 'Bank') + accSuf + ' - Fee (' + feePct + '%): -LKR ' + money(m.total_fee) + ' | Net: LKR ' + money(m.net_settlement);
                    blocks.push(blkItemRow(name, sub, 'LKR ' + money(m.total_payments), C.slate900, true));
                });
                blocks.push(blkKvRow('OVERALL CARD TOTAL:', 'LKR ' + money(cardSum.overall_total_payments || 0), { bold: true, bg: C.slate50, marginTop: 6 }));
                blocks.push(blkKvRow('Total Machine Fees:', '- LKR ' + money(cardSum.overall_total_fees || 0), { bg: C.slate50, labelColor: C.danger, valueColor: C.danger }));
                blocks.push(blkKvRow('Net Bank Settlement:', 'LKR ' + money(cardSum.overall_net_settlement || 0), { bold: true, bg: C.slate50, valueColor: C.primaryDark }));
            } else if (cardSales > 0) {
                blocks.push(blkKvRow('Total POS Card Sales', 'LKR ' + money(cardSales), { bold: true }));
            } else {
                blocks.push({
                    h: 24,
                    draw(out, topY) {
                        out.push(opText('No card machine transactions recorded', MARGIN_X + CARD_W / 2 - 80, topY - 14, 'F1', 8.5, C.slate400));
                    }
                });
            }
            renderCard({ title: 'Card Machine Settlements' }, blocks);
        })();

        // ────────────────── CARD 6: PHYSICAL CASH DENOMINATIONS ──────────────────
        (function renderDenominationsCard() {
            if (!denoms || typeof denoms !== 'object') return;
            const notes = [5000, 2000, 1000, 500, 100, 50, 20];
            const blocks = [];
            let totalCount = 0;
            notes.forEach(nt => {
                const cnt = parseInt(denoms[nt] || 0, 10);
                if (cnt > 0) {
                    totalCount += cnt;
                    blocks.push(blkKvRow('Rs. ' + nt.toLocaleString('en-US') + ' x ' + cnt + ' notes', 'LKR ' + money(nt * cnt), { bottomRule: true }));
                }
            });
            const coins = parseFloat(denoms.coins || 0);
            if (coins > 0) {
                blocks.push(blkKvRow('Coins Total', 'LKR ' + money(coins), { bottomRule: true }));
            }
            if (blocks.length === 0) return;

            const actualCounted = parseFloat(
                bday.actual_cash !== null && bday.actual_cash !== undefined
                    ? bday.actual_cash
                    : (drawer.expected_cash || 0)
            );
            blocks.push(blkKvRow('Total Notes Count: ' + totalCount + ' notes', 'Counted: LKR ' + money(actualCounted), {
                bold: true,
                topRule: true,
                dashed: true,
                valueColor: C.primaryDark,
                marginTop: 4
            }));
            renderCard({ title: 'Physical Cash Denominations' }, blocks);
        })();

        // ────────────────── CARD 7: DETAILED BREAKDOWN & LOGS ──────────────────
        (function renderDetailedLogsCard() {
            const blocks = [];
            function addGroupHeading(title) {
                blocks.push({
                    h: 24,
                    draw(out, topY) {
                        const bxBot = topY - 21;
                        out.push(opFillRoundRect(MARGIN_X + PAD_X, bxBot, CARD_W - PAD_X * 2, 18, 4, C.slate100, C.border, 0.5));
                        out.push(opText(title, MARGIN_X + PAD_X + 8, bxBot + 6, 'F2', 8.6, C.slate800));
                    }
                });
            }

            // A. Customer Credit Collections
            const colItems = custColl.items || [];
            if (colItems.length > 0 || parseFloat(custColl.total || 0) > 0) {
                addGroupHeading('Customer Credit Collections (' + colItems.length + ')');
                colItems.forEach(c => {
                    blocks.push(blkItemRow((c.reference_no || 'COL') + ' - ' + (c.customer_name || 'Customer'), null, 'LKR ' + money(c.amount_paid ?? c.amount ?? 0), C.slate900, true));
                });
                blocks.push(blkKvRow('TOTAL CREDIT COLLECTED:', 'LKR ' + money(custColl.total || 0), { bold: true, indent: 6, labelColor: C.success, valueColor: C.success }));
            }

            // B. Supplier Payments & Advances
            const supItems = suppPmts.items || [];
            if (supItems.length > 0 || parseFloat(suppPmts.total || 0) > 0) {
                addGroupHeading('Supplier Payments & Advances (' + supItems.length + ')');
                supItems.forEach(s => {
                    blocks.push(blkItemRow((s.payment_no || 'PMT') + ' - ' + (s.supplier_name || 'Supplier'), fmtSource(s.payment_method), '- LKR ' + money(s.total_amount || 0), C.danger, true));
                });
                if (parseFloat(suppPmts.cash_amount || 0) > 0) blocks.push(blkKvRow('Cash Paid:', 'LKR ' + money(suppPmts.cash_amount), { indent: 6, fontSize: 8.4 }));
                if (parseFloat(suppPmts.bank_amount || 0) > 0) blocks.push(blkKvRow('Bank / Chq Paid:', 'LKR ' + money(suppPmts.bank_amount), { indent: 6, fontSize: 8.4 }));
                blocks.push(blkKvRow('TOTAL SUPPLIER PAYMENTS:', 'LKR ' + money(suppPmts.total || 0), { bold: true, indent: 6, labelColor: C.danger, valueColor: C.danger }));
            }

            // C. Employee Advance Payments
            const empItems = empAdv.items || [];
            if (empItems.length > 0 || parseFloat(empAdv.total || 0) > 0) {
                addGroupHeading('Employee Advance Payments (' + empItems.length + ')');
                empItems.forEach(ea => {
                    blocks.push(blkItemRow((ea.advance_no ? ea.advance_no + ' - ' : '') + (ea.employee_name || 'Employee'), fmtSource(ea.payment_method), '- LKR ' + money(ea.amount || 0), C.danger, true));
                });
                if (parseFloat(empAdv.cash_amount || 0) > 0) blocks.push(blkKvRow('Cash Advances:', 'LKR ' + money(empAdv.cash_amount), { indent: 6, fontSize: 8.4 }));
                if (parseFloat(empAdv.bank_amount || 0) > 0) blocks.push(blkKvRow('Bank / Other Advances:', 'LKR ' + money(empAdv.bank_amount), { indent: 6, fontSize: 8.4 }));
                blocks.push(blkKvRow('TOTAL EMPLOYEE ADVANCES:', 'LKR ' + money(empAdv.total || 0), { bold: true, indent: 6, labelColor: C.danger, valueColor: C.danger }));
            }

            // D. Petty Cash Operating Expenses
            const pettyItems = pettyExp.items || [];
            if (pettyItems.length > 0 || parseFloat(pettyExp.total || 0) > 0) {
                addGroupHeading('Petty Cash Operating Expenses (' + pettyItems.length + ')');
                pettyItems.forEach(v => {
                    blocks.push(blkItemRow((v.voucher_no ? v.voucher_no + ' - ' : '') + (v.category_name || 'Operating Expense'), 'Payee: ' + (v.payee || 'Payee'), '- LKR ' + money(v.amount || 0), C.danger, true));
                });
                blocks.push(blkKvRow('TOTAL PETTY CASH EXPENSES:', 'LKR ' + money(pettyExp.total || 0), { bold: true, indent: 6, labelColor: C.danger, valueColor: C.danger }));
            }

            // E. Petty Cash Reimbursements
            const reimItems = pettyReimb.items || [];
            if (reimItems.length > 0 || parseFloat(pettyReimb.total || 0) > 0) {
                addGroupHeading('Petty Cash Reimbursements (' + reimItems.length + ')');
                reimItems.forEach(pr => {
                    blocks.push(blkItemRow((pr.reimbursement_no ? pr.reimbursement_no + ' - ' : '') + 'From ' + fmtSource(pr.source_type), null, 'LKR ' + money(pr.amount || 0), C.slate900, true));
                });
                if (parseFloat(pettyReimb.drawer_amount || 0) > 0) blocks.push(blkKvRow('From Cash Drawer:', 'LKR ' + money(pettyReimb.drawer_amount), { indent: 6, fontSize: 8.4 }));
                blocks.push(blkKvRow('TOTAL REIMBURSED TO PETTY CASH:', 'LKR ' + money(pettyReimb.total || 0), { bold: true, indent: 6, valueColor: C.primaryDark }));
            }

            // F. Centralized Business Expenses
            const genItems = genExp.items || [];
            const genCats = genExp.category_breakdown || {};
            const catKeys = Object.keys(genCats);
            if (genItems.length > 0 || parseFloat(genExp.total || 0) > 0) {
                addGroupHeading('Centralized Business Expenses (' + genItems.length + ')');
                catKeys.forEach(cn => {
                    blocks.push(blkKvRow('- ' + cn, 'LKR ' + money(genCats[cn]), { indent: 6, fontSize: 8.4 }));
                });
                genItems.forEach(ge => {
                    const sub = [ge.payee || ge.description || '', ge.payment_method ? '[' + fmtSource(ge.payment_method) + ']' : ''].filter(Boolean).join(' ');
                    blocks.push(blkItemRow((ge.expense_no || 'EXP') + ' - ' + (ge.category_name || 'Expense'), sub, '- LKR ' + money(ge.amount || 0), C.danger, true));
                });
                if (parseFloat(genExp.cash_drawer || 0) > 0) blocks.push(blkKvRow('From Cash Drawer:', 'LKR ' + money(genExp.cash_drawer), { indent: 6, fontSize: 8.4 }));
                if (parseFloat(genExp.bank || 0) > 0) blocks.push(blkKvRow('From Bank:', 'LKR ' + money(genExp.bank), { indent: 6, fontSize: 8.4 }));
                if (parseFloat(genExp.cash_in_hand || 0) > 0) blocks.push(blkKvRow('From Cash in Hand:', 'LKR ' + money(genExp.cash_in_hand), { indent: 6, fontSize: 8.4 }));
                if (parseFloat(genExp.petty_cash || 0) > 0) blocks.push(blkKvRow('From Petty Cash:', 'LKR ' + money(genExp.petty_cash), { indent: 6, fontSize: 8.4 }));
                if (parseFloat(genExp.unpaid || 0) > 0) blocks.push(blkKvRow('Unpaid / Payable:', 'LKR ' + money(genExp.unpaid), { indent: 6, fontSize: 8.4, valueColor: C.warning }));
                blocks.push(blkKvRow('TOTAL BUSINESS EXPENSES:', 'LKR ' + money(genExp.total || 0), { bold: true, indent: 6, labelColor: C.danger, valueColor: C.danger }));
            }

            // G. Payroll Salary Disbursements
            const payItems = payroll.items || [];
            if (payItems.length > 0 || parseFloat(payroll.total || 0) > 0) {
                addGroupHeading('Payroll Salary Disbursements (' + payItems.length + ')');
                payItems.forEach(pp => {
                    blocks.push(blkItemRow(pp.employee_name || 'Employee', (pp.period_name || 'Salary') + ' - ' + fmtSource(pp.payment_method), '- LKR ' + money(pp.amount || 0), C.danger, true));
                });
                if (parseFloat(payroll.cash_amount || 0) > 0) blocks.push(blkKvRow('Salary Cash:', 'LKR ' + money(payroll.cash_amount), { indent: 6, fontSize: 8.4 }));
                if (parseFloat(payroll.bank_amount || 0) > 0) blocks.push(blkKvRow('Salary Bank:', 'LKR ' + money(payroll.bank_amount), { indent: 6, fontSize: 8.4 }));
                blocks.push(blkKvRow('TOTAL SALARIES PAID:', 'LKR ' + money(payroll.total || 0), { bold: true, indent: 6, labelColor: C.danger, valueColor: C.danger }));
            }

            // H. Sales Returns & Store Credits
            const retItems = refunds.items || [];
            if (retItems.length > 0 || parseFloat(refunds.total || 0) > 0) {
                addGroupHeading('Sales Returns & Store Credits (' + retItems.length + ')');
                retItems.forEach(ret => {
                    blocks.push(blkItemRow('#' + (ret.return_no || ret.id) + ' - ' + (ret.customer_name || 'Customer'), ret.settlement_label || ret.refund_method || '', 'LKR ' + money(ret.amount || 0), C.slate900, true));
                });
                if (parseFloat(refunds.cash_amount || 0) > 0) blocks.push(blkKvRow('Cash Refunds:', 'LKR ' + money(refunds.cash_amount), { indent: 6, fontSize: 8.4, valueColor: C.danger }));
                if (parseFloat(refunds.credit_notes_amount || 0) > 0) blocks.push(blkKvRow('Store Credit Notes:', 'LKR ' + money(refunds.credit_notes_amount), { indent: 6, fontSize: 8.4 }));
                blocks.push(blkKvRow('TOTAL RETURNS PROCESSED:', 'LKR ' + money(refunds.total || 0), { bold: true, indent: 6 }));
            }

            // I. Manual Cash Adjustments
            const manItems = manualMov.items || [];
            if (manItems.length > 0 || parseFloat(manualMov.total_in || 0) > 0 || parseFloat(manualMov.total_out || 0) > 0) {
                addGroupHeading('Manual Cash Adjustments (' + manItems.length + ')');
                manItems.forEach(ml => {
                    const isIn = (ml.movement_type === 'cash_in' || String(ml.direction || '').toLowerCase() === 'in');
                    const desc = [ml.reason, ml.notes].filter(Boolean).join(' - ') || 'Manual';
                    blocks.push(blkItemRow((isIn ? '+ Cash In: ' : '- Cash Out: ') + desc, null, 'LKR ' + money(ml.amount || 0), isIn ? C.success : C.danger, true));
                });
                if (parseFloat(manualMov.total_in || 0) > 0) blocks.push(blkKvRow('Total Cash In (+):', 'LKR ' + money(manualMov.total_in), { bold: true, indent: 6, labelColor: C.success, valueColor: C.success }));
                if (parseFloat(manualMov.total_out || 0) > 0) blocks.push(blkKvRow('Total Cash Out (-):', 'LKR ' + money(manualMov.total_out), { bold: true, indent: 6, labelColor: C.danger, valueColor: C.danger }));
            }

            if (blocks.length > 0) {
                renderCard({ title: 'Detailed Breakdown & Logs' }, blocks);
            }
        })();

        // ────────────────── CARD 8: CLOSING NOTES ──────────────────
        if (bday.notes && String(bday.notes).trim()) {
            const noteLines = sanitizeMultiline(bday.notes);
            const nBlocks = [];
            noteLines.forEach(rawLn => {
                wrapText(rawLn, CARD_W - PAD_X * 2, 8.8, 'F1').forEach(wl => {
                    nBlocks.push({
                        h: 13,
                        draw(out, topY) {
                            out.push(opText(wl, MARGIN_X + PAD_X, topY - 10, 'F1', 8.8, C.slate600));
                        }
                    });
                });
            });
            if (nBlocks.length > 0) {
                renderCard({ title: 'Register Notes & Remarks' }, nBlocks);
            }
        }

        if (pageOps.length > 1) pages.push(pageOps);

        // Assemble clean PDF 1.4 binary (no outer headers, no nav bars, no footers)
        const objects = [];
        objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        objects[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>';
        objects[6] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold /Encoding /WinAnsiEncoding >>';

        const fontRes = '<< /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R /F4 6 0 R >> >>';
        const pageRefs = [];
        let nextId = 7;

        pages.forEach(pOps => {
            const streamData = pOps.join('\n');
            const contentId = nextId++;
            const pageId = nextId++;
            objects[contentId] = `<< /Length ${streamData.length} >>\nstream\n${streamData}\nendstream`;
            objects[pageId] = `<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ${PAGE_W.toFixed(2)} ${PAGE_H.toFixed(2)}] /Resources ${fontRes} /Contents ${contentId} 0 R >>`;
            pageRefs.push(`${pageId} 0 R`);
        });

        objects[2] = `<< /Type /Pages /Kids [${pageRefs.join(' ')}] /Count ${pageRefs.length} >>`;

        let pdf = '%PDF-1.4\n';
        const offsets = [0];
        for (let id = 1; id < objects.length; id++) {
            offsets[id] = pdf.length;
            pdf += `${id} 0 obj\n${objects[id]}\nendobj\n`;
        }

        const xrefStart = pdf.length;
        pdf += `xref\n0 ${objects.length}\n`;
        pdf += '0000000000 65535 f \n';
        for (let id = 1; id < objects.length; id++) {
            pdf += `${String(offsets[id]).padStart(10, '0')} 00000 n \n`;
        }
        pdf += `trailer\n<< /Size ${objects.length} /Root 1 0 R >>\nstartxref\n${xrefStart}\n%%EOF`;

        const bytes = new Uint8Array(pdf.length);
        for (let i = 0; i < pdf.length; i++) {
            bytes[i] = pdf.charCodeAt(i) & 0xff;
        }
        return new Blob([bytes], { type: 'application/pdf' });
    }

    function getFilename(reportData) {
        const bday = (reportData && reportData.business_day) || {};
        const dStr = (bday.business_date || new Date().toISOString().slice(0, 10)).replace(/[^0-9-]/g, '');
        const idStr = bday.id ? '_' + bday.id : '';
        return `Day_End_Report_${dStr}${idStr}.pdf`;
    }

    function triggerDownloadBlob(blob, filename) {
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        setTimeout(() => {
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }, 1200);
    }

    global.CurtissDayEndPDF = {
        generateBlob: function (reportData) {
            return buildPdfDocument(reportData);
        },
        getFilename: getFilename,
        download: function (reportData) {
            if (!reportData || !reportData.business_day) {
                if (global.CurtissMobile) CurtissMobile.toast('Load a Day End report first.', 'warning');
                return;
            }
            const blob = buildPdfDocument(reportData);
            const filename = getFilename(reportData);
            triggerDownloadBlob(blob, filename);
            if (global.CurtissMobile) CurtissMobile.toast('PDF downloaded: ' + filename, 'success');
        },
        share: async function (reportData) {
            if (!reportData || !reportData.business_day) {
                if (global.CurtissMobile) CurtissMobile.toast('Load a Day End report first.', 'warning');
                return;
            }
            const bday = reportData.business_day;
            const branchName = (reportData.branch_info && reportData.branch_info.branch_name) || bday.branch_name || 'Branch';
            const filename = getFilename(reportData);
            const blob = buildPdfDocument(reportData);
            const pdfFile = new File([blob], filename, { type: 'application/pdf' });

            const shareTitle = `Day End Report - ${branchName} (${bday.business_date || ''})`;
            const shareText = `Day End Report for ${branchName} (${bday.business_date || ''}, Day #${bday.id || ''}).`;

            if (navigator.canShare && navigator.canShare({ files: [pdfFile] })) {
                try {
                    await navigator.share({
                        title: shareTitle,
                        text: shareText,
                        files: [pdfFile]
                    });
                    return;
                } catch (err) {
                    if (err && err.name === 'AbortError') {
                        return;
                    }
                    console.warn('[DayEndPDF] File share failed, falling back:', err);
                }
            }

            triggerDownloadBlob(blob, filename);
            if (global.CurtissMobile) {
                CurtissMobile.toast('Native file sharing unavailable on this browser; PDF downloaded instead.', 'info', 4000);
            }
        }
    };
})(window);

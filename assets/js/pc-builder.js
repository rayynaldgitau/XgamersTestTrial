(function () {
    'use strict';

    const form = document.getElementById('pcBuilderForm');
    const summaryList = document.getElementById('buildSummaryList');
    const totalEl = document.getElementById('buildTotalAmount');
    const whatsappLink = document.getElementById('sendBuildWhatsApp');
    const resetBtn = document.getElementById('resetBuildBtn');

    if (!form || !summaryList || !totalEl || !whatsappLink) {
        return;
    }

    const selects = Array.from(form.querySelectorAll('.builder-select'));
    const whatsappDigits = (form.dataset.whatsapp || '').replace(/\D+/g, '');

    function formatKsh(amount) {
        return 'Ksh ' + Number(amount).toLocaleString('en-US');
    }

    function updateBuildSummary() {
        let total = 0;
        const lines = ['Hello XGAMERtechnologies, here is my custom PC build:'];
        summaryList.textContent = '';

        selects.forEach(function (select) {
            const option = select.options[select.selectedIndex];
            const label = select.dataset.partLabel || select.name;
            const partName = option.dataset.name || option.textContent;
            const price = Number(option.dataset.price || 0);

            total += price;
            lines.push('- ' + label + ': ' + partName + ' (' + formatKsh(price) + ')');

            const li = document.createElement('li');
            li.className = 'list-group-item px-0 d-flex justify-content-between align-items-start gap-2';

            const left = document.createElement('div');
            const labelSpan = document.createElement('span');
            labelSpan.className = 'd-block small text-secondary';
            labelSpan.textContent = label;

            const nameSpan = document.createElement('span');
            nameSpan.className = 'fw-semibold';
            nameSpan.textContent = partName;

            left.appendChild(labelSpan);
            left.appendChild(nameSpan);

            const right = document.createElement('span');
            right.className = 'fw-semibold text-nowrap';
            right.textContent = formatKsh(price);

            li.appendChild(left);
            li.appendChild(right);
            summaryList.appendChild(li);
        });

        totalEl.textContent = formatKsh(total);
        lines.push('Estimated Total: ' + formatKsh(total));

        whatsappLink.href = 'https://wa.me/' + whatsappDigits + '?text=' + encodeURIComponent(lines.join('\n'));
    }

    selects.forEach(function (select) {
        select.addEventListener('change', updateBuildSummary);
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            selects.forEach(function (select) {
                select.selectedIndex = 0;
            });
            updateBuildSummary();
        });
    }

    updateBuildSummary();
})();

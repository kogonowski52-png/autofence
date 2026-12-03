const navigation = document.querySelector('#navigation');
const mobileToggle = document.querySelector('.mobile-toggle');
const navGroups = [...document.querySelectorAll('.nav-group')];

function toggleMobile(open) {
    navigation.classList.toggle('active', open);
    mobileToggle.setAttribute('aria-expanded', String(open));
    if (!open) navGroups.forEach(group => { group.open = false; });
}

mobileToggle.addEventListener('click', () => toggleMobile(!navigation.classList.contains('active')));
document.querySelector('[data-mobile-menu]').addEventListener('click', () => {
    toggleMobile(!navigation.classList.contains('active'));
    mobileToggle.focus();
});
navGroups.forEach(group => {
    group.addEventListener('toggle', () => {
        if (group.open) navGroups.filter(other => other !== group).forEach(other => { other.open = false; });
    });
});
document.addEventListener('click', event => {
    if (!event.target.closest('.header, .mobile-bar')) toggleMobile(false);
});
document.addEventListener('keydown', event => {
    if (event.key !== 'Escape' || document.querySelector('dialog[open]')) return;
    const open = navGroups.find(group => group.open);
    if (open) {
        open.open = false;
        open.querySelector('summary').focus();
    } else if (navigation.classList.contains('active')) {
        toggleMobile(false);
        mobileToggle.focus();
    }
});
navigation.querySelectorAll('a:not([data-category])').forEach(link => {
    link.addEventListener('click', () => toggleMobile(false));
});

const form = document.querySelector('#quick-estimate');
if (form) {
    const fields = form.elements;
    const result = form.querySelector('.estimate-result');
    const currency = new Intl.NumberFormat('pl-PL', { style: 'currency', currency: 'PLN' });

    function calculate() {
        const length = fields.namedItem('length').valueAsNumber;
        const rate = Number(fields.type.selectedOptions[0].dataset.rate);
        const factor = Number(fields.height.selectedOptions[0].dataset.factor);
        const base = fields.base.checked ? Number(fields.base.value) : 0;
        const materials = Math.round(length * (rate * factor + base) * 100);
        const labor = fields.labor.checked ? Math.round(length * Number(fields.labor.value) * 100) : 0;
        document.querySelector('#materials').value = currency.format(materials / 100);
        document.querySelector('#labor-cost').value = currency.format(labor / 100);
        document.querySelector('#total').value = currency.format((materials + labor) / 100);
    }

    form.addEventListener('submit', event => {
        event.preventDefault();
        calculate();
        result.hidden = false;
    });
    form.addEventListener('input', () => {
        if (!form.checkValidity()) result.hidden = true;
        if (!result.hidden) calculate();
    });

    document.querySelectorAll('[data-category]').forEach(link => {
        link.addEventListener('click', event => {
            event.preventDefault();
            document.querySelector('#oferta-' + link.dataset.category).showModal();
            toggleMobile(false);
        });
    });
    document.querySelectorAll('[data-use-type]').forEach(link => {
        link.addEventListener('click', () => {
            const option = [...fields.type.options].find(item => item.value === link.dataset.useType);
            if (option) fields.type.value = option.value;
            link.closest('dialog').close();
            requestAnimationFrame(() => fields.type.focus({ preventScroll: true }));
            if (!result.hidden && form.checkValidity()) calculate();
        });
    });

    document.querySelectorAll('[data-close-dialog]').forEach(link => {
        link.addEventListener('click', () => link.closest('dialog').close());
    });

    const gallery = document.querySelector('#galeria');
    const photo = document.querySelector('#photo-dialog');
    document.querySelector('[data-gallery]').addEventListener('click', event => {
        event.preventDefault();
        gallery.showModal();
    });

    document.querySelector('#gallery-filter').addEventListener('change', event => {
        const group = event.currentTarget.value;
        gallery.querySelectorAll('[data-group]').forEach(figure => {
            figure.hidden = Boolean(group && figure.dataset.group !== group);
        });
    });
    document.querySelectorAll('[data-photo]').forEach(link => {
        link.addEventListener('click', event => {
            event.preventDefault();
            const image = photo.querySelector('img');
            image.src = link.href;
            image.alt = link.querySelector('img').alt;
            photo.querySelector('figcaption').textContent = image.alt + ' · Wizualizacja demonstracyjna';
            photo.showModal();
        });
    });
    document.querySelectorAll('dialog').forEach(dialog => {
        dialog.querySelector('.dialog-close').addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', event => {
            if (event.target !== dialog) return;
            const rect = dialog.getBoundingClientRect();
            if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) {
                dialog.close();
            }
        });
    });
}

const moreFaq = document.querySelector('.more-faq');
if (moreFaq) {
    const faqMore = document.querySelector('#faq-more');
    faqMore.hidden = true;
    moreFaq.hidden = false;
    moreFaq.addEventListener('click', () => {
        faqMore.hidden = !faqMore.hidden;
        moreFaq.setAttribute('aria-expanded', String(!faqMore.hidden));
        moreFaq.firstChild.nodeValue = faqMore.hidden ? 'Więcej pytań ' : 'Mniej pytań ';
    });
}

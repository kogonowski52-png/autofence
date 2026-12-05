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
            fields.type.dispatchEvent(new Event('change', { bubbles: true }));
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
            photo.querySelector('figcaption').textContent = image.alt + ' · Zdjęcie z galerii Bramtex';
            photo.showModal();
        });
    });
    document.querySelectorAll('dialog').forEach(dialog => {
        const close = dialog.querySelector('.dialog-close');
        if (!close) return;
        close.addEventListener('click', () => dialog.close());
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

const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
if ('IntersectionObserver' in window && !motion.matches) {
    const observer = new IntersectionObserver(entries => {
        for (const entry of entries) {
            if (entry.isIntersecting) {
                entry.target.classList.remove('reveal-pending');
                observer.unobserve(entry.target);
            }
        }
    }, { threshold: .08 });
    document.querySelectorAll('[data-reveal]').forEach(section => {
        if (section.getBoundingClientRect().top > window.innerHeight + 40) {
            section.classList.add('reveal-pending');
            observer.observe(section);
        }
    });
    motion.addEventListener('change', event => {
        if (event.matches) {
            observer.disconnect();
            document.querySelectorAll('.reveal-pending').forEach(section => section.classList.remove('reveal-pending'));
        }
    });
}

const projectDialog = document.querySelector('#project-viewer');
if(projectDialog) {
    const list=[...document.querySelectorAll('[data-project-image]')];
    let index=0;
    function projectPhoto(step) {
        index=(index+step+list.length)%list.length;
        const item=list[index], image=document.querySelector('#project-photo');
        image.src=item.href; image.alt=item.dataset.caption;
        document.querySelector('#project-caption').textContent=item.dataset.caption+' · '+(index+1)+' / '+list.length;
    }
    list.forEach((item,i)=>item.addEventListener('click',event=>{event.preventDefault();index=i;projectPhoto(0);projectDialog.showModal();}));
    document.querySelector('#project-prev').onclick=()=>projectPhoto(-1);
    document.querySelector('#project-next').onclick=()=>projectPhoto(1);
    const full=document.querySelector('#project-fullscreen');
    if(projectDialog.requestFullscreen){
        full.hidden=false;
        full.onclick=async()=>{try{if(document.fullscreenElement)await document.exitFullscreen();else await projectDialog.requestFullscreen();}catch{full.hidden=true;}};
    }
    projectDialog.addEventListener('close',()=>{if(document.fullscreenElement===projectDialog)document.exitFullscreen().catch(()=>{});});
    document.querySelector('#project-close').onclick=()=>projectDialog.close();
    projectDialog.addEventListener('keydown',event=>{
        if(event.key==='ArrowLeft')projectPhoto(-1);
        if(event.key==='ArrowRight')projectPhoto(1);
    });
}

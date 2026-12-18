import '../css/site-visit-form.css';

document.addEventListener('DOMContentLoaded', () => {
    const menuButton = document.querySelector('[data-menu-button]');
    const menu = document.querySelector('[data-menu]');

    menuButton?.addEventListener('click', () => {
        const open = menu?.classList.toggle('open') ?? false;
        menuButton.setAttribute('aria-expanded', String(open));
    });

    menu?.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => {
        menu.classList.remove('open');
        menuButton?.setAttribute('aria-expanded', 'false');
    }));

    // Load YouTube only when a visitor presses play, so the home page stays light.
    document.querySelectorAll('[data-youtube-facade]').forEach((player) => {
        player.addEventListener('click', (event) => {
            const id = player.dataset.youtubeFacade;
            if (!/^[A-Za-z0-9_-]{11}$/.test(id)) return;
            event.preventDefault();
            const frame = document.createElement('iframe');
            frame.src = `https://www.youtube-nocookie.com/embed/${id}?autoplay=1&rel=0&modestbranding=1&playsinline=1`;
            frame.title = player.dataset.youtubeTitle || 'Video';
            frame.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
            frame.referrerPolicy = 'strict-origin-when-cross-origin';
            frame.allowFullscreen = true;
            const box = document.createElement('div');
            box.className = 'education-player';
            box.append(frame);
            player.replaceWith(box);
            frame.focus();
        }, { once: true });
    });

    document.querySelectorAll('[data-accordion]').forEach((accordion) => {
        const items = [...accordion.querySelectorAll('details')];

        items.forEach((item) => item.addEventListener('toggle', () => {
            if (!item.open) return;

            items.forEach((otherItem) => {
                if (otherItem !== item) otherItem.open = false;
            });
        }));
    });
});

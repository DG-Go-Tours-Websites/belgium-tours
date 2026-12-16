import 'trix';
import 'trix/dist/trix.css';
import './passkeys';

// Block file attachments in the rich-text editor: images go through Admin > Media instead.
document.addEventListener('trix-file-accept', (e) => e.preventDefault());

// The live web server refuses an upload whose file name has an apostrophe, quote or semicolon (the request never reaches the site),
// so every chosen file is given a plain name in the browser first. Capture phase: runs before the previews read the file.
document.addEventListener('change', ({ target }) => {
    if (target.type !== 'file' || ! target.files.length) return;
    const plain = (name) => {
        const dot = name.lastIndexOf('.');
        const base = (dot > 0 ? name.slice(0, dot) : name).normalize('NFD').replace(/[̀-ͯ]/g, '')
            .replace(/[^A-Za-z0-9_-]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 80);
        return (base || 'photo') + (dot > 0 ? '.' + name.slice(dot + 1).toLowerCase().replace(/[^a-z0-9]/g, '') : '');
    };
    const files = new DataTransfer();
    for (const file of target.files) files.items.add(new File([file], plain(file.name), { type: file.type, lastModified: file.lastModified }));
    target.files = files.files;
}, true);

const editor = document.querySelector('[data-seo-editor]')
if (editor) {
    const title = editor.querySelector('[data-preview-title]')
    const description = editor.querySelector('[data-preview-description]')
    const update = () => {
        title.textContent = (editor.elements.title.value.trim() || 'Tytuł z podstrony') + ' | AutoFence'
        description.textContent = editor.elements.description.value.trim() || 'Opis z podstrony'
    }
    editor.addEventListener('input', update)
}

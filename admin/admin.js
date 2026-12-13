const authApi = new URL('../api/auth.php', import.meta.url);
const projectsApi = new URL('../api/projects.php', import.meta.url);
const contactApi = new URL('../api/contact.php', import.meta.url);
const byId = (id) => document.getElementById(id);

const signin = byId('signin');
const authLoading = byId('auth-loading');
const setupSection = byId('setup-section');
const setupForm = byId('setup-form');
const setupUsernameInput = byId('setup-username');
const setupPasswordInput = byId('setup-password');
const setupConfirmInput = byId('setup-confirm');
const setupError = byId('setup-error');
const setupButton = byId('setup-button');

const signinSection = byId('signin-section');
const signinForm = byId('signin-form');
const loginUsernameInput = byId('login-username');
const loginPasswordInput = byId('login-password');
const signinButton = byId('signin-button');
const signinError = byId('signin-error');

const dashboard = byId('dashboard');
const dashboardHeading = byId('dashboard-heading');
const dashboardStatus = byId('dashboard-status');
const currentUserBadge = byId('current-user');
const changePasswordButton = byId('change-password-button');
const signoutButton = byId('signout-button');

const passwordDialog = byId('password-dialog');
const passwordForm = byId('password-form');
const currentPasswordInput = byId('current-password');
const newPasswordInput = byId('new-password');
const confirmNewPasswordInput = byId('confirm-new-password');
const passwordError = byId('password-error');
const passwordSuccess = byId('password-success');
const cancelPasswordButton = byId('cancel-password');
const savePasswordButton = byId('save-password');

const tabButtons = [...document.querySelectorAll('.tab-button')];
const panels = {
    'tab-projects': byId('panel-projects'),
    'tab-messages': byId('panel-messages'),
    'tab-contact-info': byId('panel-contact-info'),
};

// Projects elements
const newButton = byId('new-button');
const projectList = byId('projects');
const rowTemplate = byId('project-row');
const emptyProjects = byId('empty-projects');
const editor = byId('editor');
const editorHeading = byId('editor-heading');
const editorForm = byId('project-form');
const editorError = byId('editor-error');
const titleInput = byId('project-title');
const imageFileInput = byId('project-image-file');
const imageUrlInput = byId('project-image-url');
const imagePreview = byId('project-image-preview');
const imagePreviewImg = byId('project-image-preview-img');
const clearImageButton = byId('clear-image-button');
const saveButton = byId('save-button');
const closeEditor = byId('close-editor');

// Messages elements
const messagesCount = byId('messages-count');
const newMessageButton = byId('new-message-button');
const messageList = byId('messages');
const messageTemplate = byId('message-row');
const emptyMessages = byId('empty-messages');
const messageEditor = byId('message-editor');
const messageEditorHeading = byId('message-editor-heading');
const messageForm = byId('message-form');
const messageEditorError = byId('message-editor-error');
const msgFirstNameInput = byId('msg-first-name');
const msgStatusField = byId('msg-status-field');
const saveMessageButton = byId('save-message-button');
const closeMessageEditor = byId('close-message-editor');

// Contact info elements
const contactInfoForm = byId('contact-info-form');
const contactInfoError = byId('contact-info-error');
const saveContactInfoButton = byId('save-contact-info-button');

// Delete dialog
const deleteDialog = byId('delete-dialog');
const deleteHeading = byId('delete-heading');
const deleteDescription = byId('delete-description');
const deleteForm = byId('delete-form');
const deleteError = byId('delete-error');
const confirmDelete = byId('confirm-delete');
const cancelDelete = byId('cancel-delete');

let csrfToken = '';
let currentUser = null;
let projects = [];
let messages = [];
let contactInfo = null;
let editingProjectId = null;
let editingMessageId = null;
let deleteTarget = null; // { type: 'project' | 'message', id: number }
let busy = false;

class ApiError extends Error {
    constructor(message, status) {
        super(message);
        this.status = status;
    }
}

async function request(baseUrl, { method = 'GET', params = {}, body } = {}) {
    const url = new URL(baseUrl);
    for (const [key, value] of Object.entries(params)) {
        if (value !== undefined && value !== null) {
            url.searchParams.set(key, String(value));
        }
    }

    const upperMethod = method.toUpperCase();
    const headers = { Accept: 'application/json' };
    if (body !== undefined) headers['Content-Type'] = 'application/json';
    if (csrfToken && upperMethod !== 'GET' && upperMethod !== 'HEAD') {
        headers['X-CSRF-Token'] = csrfToken;
    }

    let response;
    try {
        response = await fetch(url, {
            method: upperMethod,
            headers,
            body: body === undefined ? undefined : JSON.stringify(body),
            cache: 'no-store',
            credentials: 'same-origin',
            redirect: 'error',
            signal: AbortSignal.timeout?.(15000),
        });
    } catch {
        throw new ApiError('The API could not be reached. Check your connection and try again.', 0);
    }

    if (response.status === 204) return;

    const payload = await response.json().catch(() => null);
    if (!response.ok) {
        throw new ApiError(payload?.error?.message || 'The API could not complete the request.', response.status);
    }
    if (!payload || !Object.hasOwn(payload, 'data')) {
        throw new ApiError('The API returned an unexpected response.', response.status);
    }
    return payload.data;
}

function setBusy(button, workingLabel, idleLabel, working) {
    busy = working;
    button.textContent = working ? workingLabel : idleLabel;
    button.ariaDisabled = String(working);
}

function switchTab(tabId) {
    for (const button of tabButtons) {
        const selected = button.id === tabId;
        button.setAttribute('aria-selected', String(selected));
        panels[button.id].hidden = !selected;
    }
    dashboardStatus.textContent = '';
}

tabButtons.forEach((button) => {
    button.addEventListener('click', () => {
        if (!busy) switchTab(button.id);
    });
});

function renderProjects() {
    const rows = projects.map((project) => {
        const row = rowTemplate.content.firstElementChild.cloneNode(true);
        row.dataset.id = project.id;
        row.querySelector('.project-name').textContent = project.title;
        const status = row.querySelector('.project-status');
        status.textContent = project.published ? 'Published' : 'Draft';
        status.classList.toggle('published', project.published);
        row.querySelector('[data-action="edit"]').setAttribute('aria-label', `Edit ${project.title}`);
        row.querySelector('[data-action="delete"]').setAttribute('aria-label', `Delete ${project.title}`);
        return row;
    });

    projectList.replaceChildren(...rows);
    emptyProjects.hidden = projects.length > 0;
}

function renderMessages() {
    messagesCount.textContent = String(messages.length);
    const rows = messages.map((msg) => {
        const row = messageTemplate.content.firstElementChild.cloneNode(true);
        row.dataset.id = msg.id;
        const fullName = `${msg.first_name} ${msg.last_name}`.trim();
        row.querySelector('.message-sender').textContent = fullName;
        const status = row.querySelector('.message-status');
        status.textContent = msg.status;
        status.dataset.status = msg.status;
        const dateLabel = msg.created_at ? new Date(msg.created_at).toLocaleString() : '';
        row.querySelector('.message-meta').textContent = `${msg.email} · ${msg.number}${dateLabel ? ` · ${dateLabel}` : ''}`;
        row.querySelector('.message-concern').textContent = msg.concern;
        row.querySelector('[data-action="edit"]').setAttribute('aria-label', `Edit message from ${fullName}`);
        row.querySelector('[data-action="delete"]').setAttribute('aria-label', `Delete message from ${fullName}`);
        return row;
    });

    messageList.replaceChildren(...rows);
    emptyMessages.hidden = messages.length > 0;
}

function renderContactInfo() {
    if (!contactInfo) return;
    contactInfoForm.elements.intro.value = contactInfo.intro ?? '';
    contactInfoForm.elements.email.value = contactInfo.email ?? '';
    contactInfoForm.elements.phone.value = contactInfo.phone ?? '';
    contactInfoForm.elements.location.value = contactInfo.location ?? '';
    contactInfoForm.elements.github_url.value = contactInfo.github_url ?? '';
    contactInfoForm.elements.linkedin_url.value = contactInfo.linkedin_url ?? '';
}

function updateImagePreview(value) {
    const trimmed = (value || '').trim();
    if (!trimmed) {
        imagePreview.hidden = true;
        imagePreviewImg.removeAttribute('src');
        return;
    }
    const isSafeData = /^data:image\/(png|jpeg|jpg|webp|gif);base64,/i.test(trimmed);
    const isHttp = /^https?:\/\//i.test(trimmed);
    const isAsset = /^assets\/[A-Za-z0-9._/-]+$/.test(trimmed) && !trimmed.includes('..');
    if (!isSafeData && !isHttp && !isAsset) {
        imagePreview.hidden = true;
        imagePreviewImg.removeAttribute('src');
        return;
    }
    imagePreviewImg.src = isAsset ? new URL(`../${trimmed}`, import.meta.url).href : trimmed;
    imagePreview.hidden = false;
}

function readFileAsDataUrl(file) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(String(reader.result || ''));
        reader.onerror = () => reject(new Error('Could not read the selected image file.'));
        reader.readAsDataURL(file);
    });
}

async function compressImageFile(file) {
    const rawUrl = await readFileAsDataUrl(file);
    if (file.type === 'image/gif' || rawUrl.length <= 250000) {
        return rawUrl;
    }

    const img = await new Promise((resolve, reject) => {
        const image = new Image();
        image.onload = () => resolve(image);
        image.onerror = () => reject(new Error('Invalid image file.'));
        image.src = rawUrl;
    });

    const maxWidth = 1280;
    const scale = img.naturalWidth > maxWidth ? maxWidth / img.naturalWidth : 1;
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(img.naturalWidth * scale));
    canvas.height = Math.max(1, Math.round(img.naturalHeight * scale));
    canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);

    const webp = canvas.toDataURL('image/webp', 0.84);
    if (webp.startsWith('data:image/webp') && webp.length <= 1400000) {
        return webp;
    }
    return canvas.toDataURL('image/jpeg', 0.82);
}

function showProjectEditor(project) {
    editingProjectId = project?.id ?? null;
    editorHeading.textContent = project ? 'Edit project' : 'Add project';
    editorForm.reset();
    editorError.textContent = '';

    if (project) {
        titleInput.value = project.title;
        editorForm.elements.description.value = project.description;
        editorForm.elements.technologies.value = project.technologies.join('\n');
        editorForm.elements.live_url.value = project.live_url;
        editorForm.elements.source_url.value = project.source_url;
        imageUrlInput.value = project.image_url || '';
        editorForm.elements.published.checked = project.published;
    }
    updateImagePreview(imageUrlInput.value);

    editor.hidden = false;
    projectList.hidden = true;
    emptyProjects.hidden = true;
    newButton.disabled = true;
    titleInput.focus();
}

function hideProjectEditor() {
    editor.hidden = true;
    editorForm.reset();
    updateImagePreview('');
    editorError.textContent = '';
    editingProjectId = null;
    projectList.hidden = false;
    emptyProjects.hidden = projects.length > 0;
    newButton.disabled = false;
}

function focusProject(id) {
    const editButton = projectList.querySelector(`[data-id="${id}"] [data-action="edit"]`);
    (editButton || newButton).focus();
}

function showMessageEditor(msg) {
    editingMessageId = msg?.id ?? null;
    messageEditorHeading.textContent = msg ? 'Edit message' : 'Add message';
    messageForm.reset();
    messageEditorError.textContent = '';
    msgStatusField.hidden = !msg;

    if (msg) {
        messageForm.elements.first_name.value = msg.first_name;
        messageForm.elements.last_name.value = msg.last_name;
        messageForm.elements.email.value = msg.email;
        messageForm.elements.number.value = msg.number;
        messageForm.elements.concern.value = msg.concern;
        messageForm.elements.status.value = msg.status;
    }

    messageEditor.hidden = false;
    messageList.hidden = true;
    emptyMessages.hidden = true;
    newMessageButton.disabled = true;
    msgFirstNameInput.focus();
}

function hideMessageEditor() {
    messageEditor.hidden = true;
    messageForm.reset();
    messageEditorError.textContent = '';
    editingMessageId = null;
    messageList.hidden = false;
    emptyMessages.hidden = messages.length > 0;
    newMessageButton.disabled = false;
}

function focusMessage(id) {
    const editButton = messageList.querySelector(`[data-id="${id}"] [data-action="edit"]`);
    (editButton || newMessageButton).focus();
}

function showAuthView(needsSetup, message = '') {
    authLoading.hidden = true;
    setupSection.hidden = !needsSetup;
    signinSection.hidden = needsSetup;
    signin.hidden = false;
    dashboard.hidden = true;
    setupError.textContent = needsSetup ? message : '';
    signinError.textContent = needsSetup ? '' : message;

    if (needsSetup) {
        setupButton.disabled = false;
        setupUsernameInput.focus();
    } else {
        signinButton.disabled = false;
        loginUsernameInput.focus();
    }
}

async function loadDashboard(authData) {
    csrfToken = authData?.csrf_token || '';
    currentUser = authData?.user || null;

    const [loadedProjects, loadedMessages, loadedInfo] = await Promise.all([
        request(projectsApi, { params: { scope: 'all' } }),
        request(contactApi),
        request(contactApi, { params: { resource: 'info' } }),
    ]);

    projects = loadedProjects;
    messages = loadedMessages;
    contactInfo = loadedInfo;
    renderProjects();
    renderMessages();
    renderContactInfo();
    switchTab('tab-projects');

    if (currentUser?.username) {
        currentUserBadge.textContent = currentUser.username;
        currentUserBadge.hidden = false;
    } else {
        currentUserBadge.hidden = true;
    }

    authLoading.hidden = true;
    setupSection.hidden = true;
    signinSection.hidden = true;
    signin.hidden = true;
    dashboard.hidden = false;
    dashboardHeading.focus();
}

function resetDashboardState(message = '', needsSetup = false) {
    csrfToken = '';
    currentUser = null;
    projects = [];
    messages = [];
    contactInfo = null;
    projectList.replaceChildren();
    messageList.replaceChildren();
    hideProjectEditor();
    hideMessageEditor();
    contactInfoForm.reset();
    contactInfoError.textContent = '';
    deleteDialog.close();
    deleteTarget = null;
    passwordDialog.close();
    passwordForm.reset();
    passwordError.textContent = '';
    passwordSuccess.textContent = '';
    dashboardStatus.textContent = '';
    currentUserBadge.hidden = true;
    loginPasswordInput.value = '';
    setupPasswordInput.value = '';
    setupConfirmInput.value = '';
    showAuthView(needsSetup, message);
}

async function signOut(message = '') {
    try {
        await request(authApi, { method: 'DELETE' });
    } catch {
        // Ignore network/401 errors when clearing client state.
    }
    resetDashboardState(message, false);
}

function showRequestError(error, element) {
    if (error.status === 401) {
        resetDashboardState('Your session expired. Please sign in again.', false);
    } else {
        element.textContent = error.message;
    }
}

setupForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (busy) return;

    setupError.textContent = '';
    const username = setupUsernameInput.value.trim();
    const password = setupPasswordInput.value;
    const confirm = setupConfirmInput.value;

    if (!username || username.length < 3) {
        setupError.textContent = 'Username must be at least 3 characters.';
        setupUsernameInput.focus();
        return;
    }
    if (password.length < 8) {
        setupError.textContent = 'Password must be at least 8 characters.';
        setupPasswordInput.focus();
        return;
    }
    if (password !== confirm) {
        setupError.textContent = 'Passwords do not match.';
        setupConfirmInput.focus();
        return;
    }

    setBusy(setupButton, 'Creating account…', 'Create account & sign in', true);
    try {
        const authData = await request(authApi, {
            method: 'POST',
            body: { action: 'setup', username, password },
        });
        setupPasswordInput.value = '';
        setupConfirmInput.value = '';
        await loadDashboard(authData);
        dashboardStatus.textContent = `Welcome, ${authData.user?.username || username}. Your admin account is ready.`;
    } catch (error) {
        setupError.textContent = error.message;
        setupUsernameInput.focus();
    } finally {
        setBusy(setupButton, 'Creating account…', 'Create account & sign in', false);
    }
});

signinForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (busy) return;

    signinError.textContent = '';
    const username = loginUsernameInput.value.trim();
    const password = loginPasswordInput.value;
    loginPasswordInput.value = '';

    if (!username || !password) {
        signinError.textContent = 'Enter your username and password.';
        (!username ? loginUsernameInput : loginPasswordInput).focus();
        return;
    }

    setBusy(signinButton, 'Signing in…', 'Sign in', true);
    loginUsernameInput.readOnly = true;
    try {
        const authData = await request(authApi, {
            method: 'POST',
            body: { action: 'login', username, password },
        });
        await loadDashboard(authData);
    } catch (error) {
        signinError.textContent = error.message;
        loginPasswordInput.focus();
    } finally {
        loginUsernameInput.readOnly = false;
        setBusy(signinButton, 'Signing in…', 'Sign in', false);
    }
});

changePasswordButton.addEventListener('click', () => {
    if (busy) return;
    passwordForm.reset();
    passwordError.textContent = '';
    passwordSuccess.textContent = '';
    passwordDialog.showModal();
    currentPasswordInput.focus();
});

cancelPasswordButton.addEventListener('click', () => {
    if (!busy) passwordDialog.close();
});

passwordDialog.addEventListener('cancel', (event) => {
    if (busy) event.preventDefault();
});

passwordForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (busy) return;

    passwordError.textContent = '';
    passwordSuccess.textContent = '';
    const currentPassword = currentPasswordInput.value;
    const newPassword = newPasswordInput.value;
    const confirmNew = confirmNewPasswordInput.value;

    if (newPassword.length < 8) {
        passwordError.textContent = 'New password must be at least 8 characters.';
        newPasswordInput.focus();
        return;
    }
    if (newPassword !== confirmNew) {
        passwordError.textContent = 'New passwords do not match.';
        confirmNewPasswordInput.focus();
        return;
    }

    setBusy(savePasswordButton, 'Updating…', 'Update password', true);
    try {
        await request(authApi, {
            method: 'POST',
            body: {
                action: 'password',
                current_password: currentPassword,
                new_password: newPassword,
            },
        });
        passwordForm.reset();
        passwordDialog.close();
        dashboardStatus.textContent = 'Password updated successfully.';
    } catch (error) {
        showRequestError(error, passwordError);
    } finally {
        setBusy(savePasswordButton, 'Updating…', 'Update password', false);
    }
});

signoutButton.addEventListener('click', () => {
    if (!busy) signOut();
});

// Projects CRUD handlers
newButton.addEventListener('click', () => {
    if (!busy && editor.hidden) showProjectEditor();
});

closeEditor.addEventListener('click', () => {
    if (busy) return;
    const previousId = editingProjectId;
    hideProjectEditor();
    focusProject(previousId);
});

projectList.addEventListener('click', (event) => {
    const button = event.target.closest('button[data-action]');
    if (busy || !button || !editor.hidden) return;

    const id = Number(button.closest('.project-row').dataset.id);
    const project = projects.find((entry) => entry.id === id);
    if (!project) return;

    if (button.dataset.action === 'edit') {
        showProjectEditor(project);
    } else {
        deleteTarget = { type: 'project', id: project.id };
        deleteHeading.textContent = 'Delete project?';
        deleteDescription.textContent = `“${project.title}” will be permanently deleted.`;
        confirmDelete.textContent = 'Delete project';
        deleteError.textContent = '';
        deleteDialog.showModal();
    }
});

imageUrlInput.addEventListener('input', () => {
    updateImagePreview(imageUrlInput.value);
});

clearImageButton.addEventListener('click', () => {
    imageFileInput.value = '';
    imageUrlInput.value = '';
    updateImagePreview('');
});

imageFileInput.addEventListener('change', async () => {
    const file = imageFileInput.files?.[0];
    if (!file) return;
    editorError.textContent = '';
    try {
        const dataUrl = await compressImageFile(file);
        if (dataUrl.length > 1500000) {
            editorError.textContent = 'Image is too large even after compression. Try a smaller image or an image URL.';
            imageFileInput.value = '';
            return;
        }
        imageUrlInput.value = dataUrl;
        updateImagePreview(dataUrl);
    } catch (error) {
        editorError.textContent = error.message;
        imageFileInput.value = '';
    }
});

editorForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (busy) return;

    const values = new FormData(editorForm);
    const body = {
        title: values.get('title').trim(),
        description: values.get('description').trim(),
        technologies: values.get('technologies').split('\n').map((tech) => tech.trim()).filter(Boolean),
        live_url: values.get('live_url').trim(),
        source_url: values.get('source_url').trim(),
        image_url: values.get('image_url').trim(),
        published: values.has('published'),
    };
    if (!body.title) {
        editorError.textContent = 'Enter a project title.';
        titleInput.focus();
        return;
    }
    if (body.technologies.length > 12 || body.technologies.some((tech) => [...tech].length > 40)) {
        editorError.textContent = 'Enter up to 12 technologies with at most 40 characters each.';
        editorForm.elements.technologies.focus();
        return;
    }

    editorError.textContent = '';
    dashboardStatus.textContent = '';
    const id = editingProjectId;
    setBusy(saveButton, 'Saving…', 'Save project', true);
    try {
        const project = await request(projectsApi, id === null
            ? { method: 'POST', body }
            : { method: 'PUT', params: { id }, body });

        projects = id === null
            ? [project, ...projects]
            : projects.map((entry) => entry.id === id ? project : entry);
        renderProjects();
        hideProjectEditor();
        focusProject(project.id);
        dashboardStatus.textContent = project.published ? 'Project saved and published.' : 'Draft saved.';
    } catch (error) {
        showRequestError(error, editorError);
    } finally {
        setBusy(saveButton, 'Saving…', 'Save project', false);
    }
});

// Messages CRUD handlers
newMessageButton.addEventListener('click', () => {
    if (!busy && messageEditor.hidden) showMessageEditor();
});

closeMessageEditor.addEventListener('click', () => {
    if (busy) return;
    const previousId = editingMessageId;
    hideMessageEditor();
    focusMessage(previousId);
});

messageList.addEventListener('click', (event) => {
    const button = event.target.closest('button[data-action]');
    if (busy || !button || !messageEditor.hidden) return;

    const id = Number(button.closest('.project-row').dataset.id);
    const msg = messages.find((entry) => entry.id === id);
    if (!msg) return;

    if (button.dataset.action === 'edit') {
        showMessageEditor(msg);
    } else {
        deleteTarget = { type: 'message', id: msg.id };
        deleteHeading.textContent = 'Delete message?';
        deleteDescription.textContent = `Message from “${msg.first_name} ${msg.last_name}” will be permanently deleted.`;
        confirmDelete.textContent = 'Delete message';
        deleteError.textContent = '';
        deleteDialog.showModal();
    }
});

messageForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (busy) return;

    const values = new FormData(messageForm);
    const body = {
        first_name: values.get('first_name').trim(),
        last_name: values.get('last_name').trim(),
        email: values.get('email').trim(),
        number: values.get('number').trim(),
        concern: values.get('concern').trim(),
    };
    const id = editingMessageId;
    if (id !== null) {
        body.status = values.get('status');
    }

    messageEditorError.textContent = '';
    dashboardStatus.textContent = '';
    setBusy(saveMessageButton, 'Saving…', 'Save message', true);
    try {
        const saved = await request(contactApi, id === null
            ? { method: 'POST', body }
            : { method: 'PUT', params: { id }, body });

        messages = id === null
            ? [saved, ...messages]
            : messages.map((entry) => entry.id === id ? saved : entry);
        renderMessages();
        hideMessageEditor();
        focusMessage(saved.id);
        dashboardStatus.textContent = id === null ? 'Message added.' : 'Message updated.';
    } catch (error) {
        showRequestError(error, messageEditorError);
    } finally {
        setBusy(saveMessageButton, 'Saving…', 'Save message', false);
    }
});

// Contact info update handler
contactInfoForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (busy) return;

    const values = new FormData(contactInfoForm);
    const body = {
        intro: values.get('intro').trim(),
        email: values.get('email').trim(),
        phone: values.get('phone').trim(),
        location: values.get('location').trim(),
        github_url: values.get('github_url').trim(),
        linkedin_url: values.get('linkedin_url').trim(),
    };

    contactInfoError.textContent = '';
    dashboardStatus.textContent = '';
    setBusy(saveContactInfoButton, 'Saving…', 'Save contact info', true);
    try {
        contactInfo = await request(contactApi, {
            method: 'PUT',
            params: { resource: 'info' },
            body,
        });
        renderContactInfo();
        dashboardStatus.textContent = 'Contact info updated.';
    } catch (error) {
        showRequestError(error, contactInfoError);
    } finally {
        setBusy(saveContactInfoButton, 'Saving…', 'Save contact info', false);
    }
});

// Shared delete dialog handler
deleteDialog.addEventListener('cancel', (event) => {
    if (busy) event.preventDefault();
});

deleteForm.addEventListener('submit', async (event) => {
    if (busy) {
        event.preventDefault();
        return;
    }
    if (event.submitter !== confirmDelete || !deleteTarget) return;

    event.preventDefault();
    deleteError.textContent = '';
    dashboardStatus.textContent = '';

    const { type, id } = deleteTarget;
    const isProject = type === 'project';
    const list = isProject ? projects : messages;
    const index = list.findIndex((entry) => entry.id === id);
    const idleLabel = isProject ? 'Delete project' : 'Delete message';

    setBusy(confirmDelete, 'Deleting…', idleLabel, true);
    cancelDelete.ariaDisabled = 'true';
    try {
        await request(isProject ? projectsApi : contactApi, {
            method: 'DELETE',
            params: { id },
        });
        deleteDialog.close();
        deleteTarget = null;
        if (isProject) {
            projects = projects.filter((entry) => entry.id !== id);
            renderProjects();
            focusProject((projects[index] ?? projects.at(-1))?.id);
            dashboardStatus.textContent = 'Project deleted.';
        } else {
            messages = messages.filter((entry) => entry.id !== id);
            renderMessages();
            focusMessage((messages[index] ?? messages.at(-1))?.id);
            dashboardStatus.textContent = 'Message deleted.';
        }
    } catch (error) {
        showRequestError(error, deleteError);
    } finally {
        setBusy(confirmDelete, 'Deleting…', idleLabel, false);
        cancelDelete.ariaDisabled = 'false';
    }
});

async function initAuth() {
    authLoading.hidden = false;
    setupSection.hidden = true;
    signinSection.hidden = true;
    try {
        const status = await request(authApi);
        if (status.authenticated) {
            await loadDashboard(status);
            return;
        }
        showAuthView(Boolean(status.needs_setup));
    } catch (error) {
        authLoading.hidden = true;
        showAuthView(false, error.message);
    }
}

initAuth();

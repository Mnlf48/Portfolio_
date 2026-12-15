const authApi = new URL('../api/auth.php', import.meta.url);
const projectsApi = new URL('../api/projects.php', import.meta.url);
const contactApi = new URL('../api/contact.php', import.meta.url);
const profileApi = new URL('../api/profile.php', import.meta.url);
const skillsApi = new URL('../api/skills.php', import.meta.url);
const settingsApi = new URL('../api/settings.php', import.meta.url);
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
const signoutButton = byId('signout-button');

const tabButtons = [...document.querySelectorAll('.tab-button')];
const panels = {
    'tab-projects': byId('panel-projects'),
    'tab-skills': byId('panel-skills'),
    'tab-messages': byId('panel-messages'),
    'tab-hero-about': byId('panel-hero-about'),
    'tab-menu-footer': byId('panel-menu-footer'),
    'tab-contact-info': byId('panel-contact-info'),
    'tab-profile': byId('panel-profile'),
};
const tabTitles = {
    'tab-projects': 'Projects',
    'tab-skills': 'Skills',
    'tab-messages': 'Messages',
    'tab-hero-about': 'Hero & About Me',
    'tab-menu-footer': 'Menu & Footer',
    'tab-contact-info': 'Contact Info',
    'tab-profile': 'Profile',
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
const backProjectEditor = byId('back-project-editor');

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
const backMessageEditor = byId('back-message-editor');

// Contact info elements
const contactInfoForm = byId('contact-info-form');
const contactInfoError = byId('contact-info-error');
const saveContactInfoButton = byId('save-contact-info-button');

// Skills elements
const skillsCount = byId('skills-count');
const newSkillButton = byId('new-skill-button');
const skillList = byId('skills');
const skillTemplate = byId('skill-row');
const emptySkills = byId('empty-skills');
const skillEditor = byId('skill-editor');
const skillEditorHeading = byId('skill-editor-heading');
const skillForm = byId('skill-form');
const skillEditorError = byId('skill-editor-error');
const skillNameInput = byId('skill-name');
const skillSortInput = byId('skill-sort-order');
const skillIconPreset = byId('skill-icon-preset');
const skillIconFileInput = byId('skill-icon-file');
const skillIconInput = byId('skill-icon');
const skillIconPreview = byId('skill-icon-preview');
const skillIconPreviewImg = byId('skill-icon-preview-img');
const saveSkillButton = byId('save-skill-button');
const closeSkillEditor = byId('close-skill-editor');
const backSkillEditor = byId('back-skill-editor');

// Menu & Footer elements
const menuFooterForm = byId('menu-footer-form');
const menuFooterError = byId('menu-footer-error');
const saveMenuFooterButton = byId('save-menu-footer-button');

// Hero & About elements
const heroAboutForm = byId('hero-about-form');
const profileImageFileInput = byId('profile-image-file');
const profileImageUrlInput = byId('profile-image-url');
const heroAboutImagePreview = byId('hero-about-image-preview');
const heroAboutImageImg = byId('hero-about-image-img');
const resetProfileImageButton = byId('reset-profile-image-button');
const heroAboutError = byId('hero-about-error');
const saveHeroAboutButton = byId('save-hero-about-button');

// Account Profile elements
const profileAccountForm = byId('profile-account-form');
const accountUsernameInput = byId('account-username');
const currentPasswordInput = byId('current-password');
const newPasswordInput = byId('new-password');
const confirmNewPasswordInput = byId('confirm-new-password');
const passwordError = byId('password-error');
const saveProfileAccountButton = byId('save-profile-account-button');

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
let skills = [];
let messages = [];
let contactInfo = null;
let siteProfile = null;
let siteSettings = null;
let editingProjectId = null;
let editingSkillId = null;
let editingMessageId = null;
let deleteTarget = null; // { type: 'project' | 'skill' | 'message', id: number }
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
    dashboardHeading.textContent = tabTitles[tabId] || 'Dashboard';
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

function renderSkills() {
    skillsCount.textContent = String(skills.length);
    const rows = skills.map((skill) => {
        const row = skillTemplate.content.firstElementChild.cloneNode(true);
        row.dataset.id = skill.id;
        const thumb = row.querySelector('.skill-thumb');
        const resolved = resolveMediaUrl(skill.icon);
        if (resolved) {
            thumb.src = resolved;
        } else {
            thumb.hidden = true;
        }
        row.querySelector('.project-name').textContent = skill.name;
        const status = row.querySelector('.project-status');
        status.textContent = skill.visible ? 'Visible' : 'Hidden';
        status.classList.toggle('published', skill.visible);
        row.querySelector('[data-action="edit"]').setAttribute('aria-label', `Edit ${skill.name}`);
        row.querySelector('[data-action="delete"]').setAttribute('aria-label', `Delete ${skill.name}`);
        return row;
    });

    skillList.replaceChildren(...rows);
    emptySkills.hidden = skills.length > 0;
}

function renderHeroAbout() {
    if (!siteProfile) return;
    heroAboutForm.elements.image_url.value = siteProfile.image_url ?? 'assets/andie-entong.jpg';
    heroAboutForm.elements.hero_greeting.value = siteProfile.hero_greeting ?? '';
    heroAboutForm.elements.hero_first_name.value = siteProfile.hero_first_name ?? '';
    heroAboutForm.elements.hero_last_name.value = siteProfile.hero_last_name ?? '';
    heroAboutForm.elements.hero_role.value = siteProfile.hero_role ?? '';
    heroAboutForm.elements.hero_primary_label.value = siteProfile.hero_primary_label ?? '';
    heroAboutForm.elements.hero_secondary_label.value = siteProfile.hero_secondary_label ?? '';
    heroAboutForm.elements.facebook_url.value = siteProfile.facebook_url ?? '';
    heroAboutForm.elements.about_heading.value = siteProfile.about_heading ?? '';
    heroAboutForm.elements.about_name.value = siteProfile.about_name ?? '';
    heroAboutForm.elements.about_role_1.value = siteProfile.about_role_1 ?? '';
    heroAboutForm.elements.about_role_2.value = siteProfile.about_role_2 ?? '';
    heroAboutForm.elements.about_bio_1.value = siteProfile.about_bio_1 ?? '';
    heroAboutForm.elements.about_bio_2.value = siteProfile.about_bio_2 ?? '';
    updateImagePreview(heroAboutForm.elements.image_url.value, heroAboutImagePreview, heroAboutImageImg);
}

function renderMenuFooter() {
    if (!siteSettings) return;
    for (const [key, value] of Object.entries(siteSettings)) {
        if (menuFooterForm.elements[key]) {
            menuFooterForm.elements[key].value = value ?? '';
        }
    }
}

function resolveMediaUrl(value) {
    const trimmed = (value || '').trim();
    if (!trimmed) return '';
    if (/^data:image\/(png|jpeg|jpg|webp|gif|svg\+xml);base64,/i.test(trimmed)) return trimmed;
    if (/^https?:\/\//i.test(trimmed)) return trimmed;
    if (/^assets\/[A-Za-z0-9._/-]+$/.test(trimmed) && !trimmed.includes('..')) {
        return new URL(`../${trimmed}`, import.meta.url).href;
    }
    if (/^<svg\b[\s\S]*<\/svg>$/i.test(trimmed)) {
        return `data:image/svg+xml;charset=utf-8,${encodeURIComponent(trimmed)}`;
    }
    return '';
}

function updateImagePreview(value, previewBox = imagePreview, previewImg = imagePreviewImg) {
    const resolved = resolveMediaUrl(value);
    if (!resolved) {
        previewBox.hidden = true;
        previewImg.removeAttribute('src');
        return;
    }
    previewImg.src = resolved;
    previewBox.hidden = false;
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
    if (file.type === 'image/gif' || file.type === 'image/svg+xml' || rawUrl.length <= 250000) {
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

function showSkillEditor(skill) {
    editingSkillId = skill?.id ?? null;
    skillEditorHeading.textContent = skill ? 'Edit skill' : 'Add skill';
    skillForm.reset();
    skillEditorError.textContent = '';

    if (skill) {
        skillNameInput.value = skill.name;
        skillSortInput.value = String(skill.sort_order ?? 1);
        skillIconInput.value = skill.icon || '';
        skillIconPreset.value = [...skillIconPreset.options].some((o) => o.value === skill.icon) ? skill.icon : '';
        skillForm.elements.visible.checked = skill.visible;
    } else {
        skillSortInput.value = String(skills.length + 1);
        skillForm.elements.visible.checked = true;
    }
    updateImagePreview(skillIconInput.value, skillIconPreview, skillIconPreviewImg);

    skillEditor.hidden = false;
    skillList.hidden = true;
    emptySkills.hidden = true;
    newSkillButton.disabled = true;
    skillNameInput.focus();
}

function hideSkillEditor() {
    skillEditor.hidden = true;
    skillForm.reset();
    updateImagePreview('', skillIconPreview, skillIconPreviewImg);
    skillEditorError.textContent = '';
    editingSkillId = null;
    skillList.hidden = false;
    emptySkills.hidden = skills.length > 0;
    newSkillButton.disabled = false;
}

function focusSkill(id) {
    const editButton = skillList.querySelector(`[data-id="${id}"] [data-action="edit"]`);
    (editButton || newSkillButton).focus();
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

    const [loadedProjects, loadedSkills, loadedMessages, loadedInfo, loadedSiteProfile, loadedSettings] = await Promise.all([
        request(projectsApi, { params: { scope: 'all' } }),
        request(skillsApi, { params: { scope: 'all' } }),
        request(contactApi),
        request(contactApi, { params: { resource: 'info' } }),
        request(profileApi),
        request(settingsApi),
    ]);

    projects = loadedProjects;
    skills = loadedSkills;
    messages = loadedMessages;
    contactInfo = loadedInfo;
    siteProfile = loadedSiteProfile;
    siteSettings = loadedSettings;
    renderProjects();
    renderSkills();
    renderMessages();
    renderContactInfo();
    renderHeroAbout();
    renderMenuFooter();
    switchTab('tab-projects');

    if (currentUser?.username) {
        currentUserBadge.textContent = currentUser.username;
        currentUserBadge.hidden = false;
        accountUsernameInput.value = currentUser.username;
    } else {
        currentUserBadge.hidden = true;
        accountUsernameInput.value = '';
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
    skills = [];
    messages = [];
    contactInfo = null;
    siteProfile = null;
    siteSettings = null;
    projectList.replaceChildren();
    skillList.replaceChildren();
    messageList.replaceChildren();
    hideProjectEditor();
    hideSkillEditor();
    hideMessageEditor();
    contactInfoForm.reset();
    contactInfoError.textContent = '';
    heroAboutForm.reset();
    heroAboutError.textContent = '';
    updateImagePreview('', heroAboutImagePreview, heroAboutImageImg);
    menuFooterForm.reset();
    menuFooterError.textContent = '';
    profileAccountForm.reset();
    passwordError.textContent = '';
    deleteDialog.close();
    deleteTarget = null;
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

profileAccountForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (busy) return;

    passwordError.textContent = '';
    dashboardStatus.textContent = '';
    const username = accountUsernameInput.value.trim();
    const currentPassword = currentPasswordInput.value;
    const newPassword = newPasswordInput.value;
    const confirmNew = confirmNewPasswordInput.value;

    if (!username || username.length < 3) {
        passwordError.textContent = 'Username must be at least 3 characters.';
        accountUsernameInput.focus();
        return;
    }

    if (newPassword || confirmNew || currentPassword) {
        if (newPassword.length < 8) {
            passwordError.textContent = 'New password must be at least 8 characters.';
            newPasswordInput.focus();
            return;
        }
        if (!currentPassword) {
            passwordError.textContent = 'Enter your current password to set a new password.';
            currentPasswordInput.focus();
            return;
        }
        if (newPassword !== confirmNew) {
            passwordError.textContent = 'New passwords do not match.';
            confirmNewPasswordInput.focus();
            return;
        }
    }

    setBusy(saveProfileAccountButton, 'Saving…', 'Save profile', true);
    try {
        const updated = await request(authApi, {
            method: 'POST',
            body: {
                action: 'profile',
                username,
                current_password: currentPassword,
                new_password: newPassword,
            },
        });
        currentUser = { id: updated.id, username: updated.username };
        currentUserBadge.textContent = updated.username;
        currentUserBadge.hidden = false;
        currentPasswordInput.value = '';
        newPasswordInput.value = '';
        confirmNewPasswordInput.value = '';
        dashboardStatus.textContent = updated.password_updated
            ? 'Username and password updated.'
            : 'Username updated.';
    } catch (error) {
        showRequestError(error, passwordError);
    } finally {
        setBusy(saveProfileAccountButton, 'Saving…', 'Save profile', false);
    }
});

async function handleImageUpload(fileInput, urlInput, errorEl, previewBox, previewImg) {
    const file = fileInput.files?.[0];
    if (!file) return;
    errorEl.textContent = '';
    try {
        const dataUrl = await compressImageFile(file);
        if (dataUrl.length > 1500000) {
            errorEl.textContent = 'Image is too large even after compression. Try a smaller image or an image URL.';
            fileInput.value = '';
            return;
        }
        urlInput.value = dataUrl;
        updateImagePreview(dataUrl, previewBox, previewImg);
    } catch (error) {
        errorEl.textContent = error.message;
        fileInput.value = '';
    }
}

profileImageUrlInput.addEventListener('input', () => {
    updateImagePreview(profileImageUrlInput.value, heroAboutImagePreview, heroAboutImageImg);
});

profileImageFileInput.addEventListener('change', () => {
    handleImageUpload(profileImageFileInput, profileImageUrlInput, heroAboutError, heroAboutImagePreview, heroAboutImageImg);
});

resetProfileImageButton.addEventListener('click', () => {
    profileImageFileInput.value = '';
    profileImageUrlInput.value = 'assets/andie-entong.jpg';
    updateImagePreview('assets/andie-entong.jpg', heroAboutImagePreview, heroAboutImageImg);
});

heroAboutForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (busy) return;

    const values = new FormData(heroAboutForm);
    const body = {
        image_url: values.get('image_url').trim() || 'assets/andie-entong.jpg',
        hero_greeting: values.get('hero_greeting').trim(),
        hero_first_name: values.get('hero_first_name').trim(),
        hero_last_name: values.get('hero_last_name').trim(),
        hero_role: values.get('hero_role').trim(),
        hero_primary_label: values.get('hero_primary_label').trim(),
        hero_secondary_label: values.get('hero_secondary_label').trim(),
        facebook_url: values.get('facebook_url').trim(),
        about_heading: values.get('about_heading').trim(),
        about_name: values.get('about_name').trim(),
        about_role_1: values.get('about_role_1').trim(),
        about_role_2: values.get('about_role_2').trim(),
        about_bio_1: values.get('about_bio_1').trim(),
        about_bio_2: values.get('about_bio_2').trim(),
    };

    heroAboutError.textContent = '';
    dashboardStatus.textContent = '';
    setBusy(saveHeroAboutButton, 'Saving…', 'Save Hero & About', true);
    try {
        siteProfile = await request(profileApi, { method: 'PUT', body });
        profileImageFileInput.value = '';
        renderHeroAbout();
        dashboardStatus.textContent = 'Hero & About Me updated.';
    } catch (error) {
        showRequestError(error, heroAboutError);
    } finally {
        setBusy(saveHeroAboutButton, 'Saving…', 'Save Hero & About', false);
    }
});

menuFooterForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (busy) return;

    const values = new FormData(menuFooterForm);
    const body = Object.fromEntries([...values.entries()].map(([k, v]) => [k, String(v).trim()]));

    menuFooterError.textContent = '';
    dashboardStatus.textContent = '';
    setBusy(saveMenuFooterButton, 'Saving…', 'Save Menu & Footer', true);
    try {
        siteSettings = await request(settingsApi, { method: 'PUT', body });
        renderMenuFooter();
        dashboardStatus.textContent = 'Menu & Footer settings updated.';
    } catch (error) {
        showRequestError(error, menuFooterError);
    } finally {
        setBusy(saveMenuFooterButton, 'Saving…', 'Save Menu & Footer', false);
    }
});

// Skills CRUD handlers
newSkillButton.addEventListener('click', () => {
    if (!busy && skillEditor.hidden) showSkillEditor();
});

function handleSkillBack() {
    if (busy) return;
    const previousId = editingSkillId;
    hideSkillEditor();
    focusSkill(previousId);
}

closeSkillEditor.addEventListener('click', handleSkillBack);
backSkillEditor.addEventListener('click', handleSkillBack);

skillList.addEventListener('click', (event) => {
    const button = event.target.closest('button[data-action]');
    if (busy || !button || !skillEditor.hidden) return;

    const id = Number(button.closest('.project-row').dataset.id);
    const skill = skills.find((entry) => entry.id === id);
    if (!skill) return;

    if (button.dataset.action === 'edit') {
        showSkillEditor(skill);
    } else {
        deleteTarget = { type: 'skill', id: skill.id };
        deleteHeading.textContent = 'Delete skill?';
        deleteDescription.textContent = `“${skill.name}” will be permanently deleted.`;
        confirmDelete.textContent = 'Delete skill';
        deleteError.textContent = '';
        deleteDialog.showModal();
    }
});

skillIconPreset.addEventListener('change', () => {
    if (!skillIconPreset.value) return;
    skillIconFileInput.value = '';
    skillIconInput.value = skillIconPreset.value;
    updateImagePreview(skillIconInput.value, skillIconPreview, skillIconPreviewImg);
});

skillIconInput.addEventListener('input', () => {
    skillIconPreset.value = [...skillIconPreset.options].some((o) => o.value === skillIconInput.value.trim())
        ? skillIconInput.value.trim()
        : '';
    updateImagePreview(skillIconInput.value, skillIconPreview, skillIconPreviewImg);
});

skillIconFileInput.addEventListener('change', () => {
    skillIconPreset.value = '';
    handleImageUpload(skillIconFileInput, skillIconInput, skillEditorError, skillIconPreview, skillIconPreviewImg);
});

skillForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (busy) return;

    const values = new FormData(skillForm);
    const body = {
        name: values.get('name').trim(),
        icon: values.get('icon').trim(),
        sort_order: Number(values.get('sort_order') || 1),
        visible: values.has('visible'),
    };
    if (!body.name) {
        skillEditorError.textContent = 'Enter a skill name.';
        skillNameInput.focus();
        return;
    }
    if (!body.icon) {
        skillEditorError.textContent = 'Choose an icon, upload an SVG/image, or paste an icon URL.';
        skillIconInput.focus();
        return;
    }

    skillEditorError.textContent = '';
    dashboardStatus.textContent = '';
    const id = editingSkillId;
    setBusy(saveSkillButton, 'Saving…', 'Save skill', true);
    try {
        const saved = await request(skillsApi, id === null
            ? { method: 'POST', body }
            : { method: 'PUT', params: { id }, body });

        skills = id === null
            ? [...skills, saved]
            : skills.map((entry) => entry.id === id ? saved : entry);
        skills.sort((a, b) => (a.sort_order - b.sort_order) || (a.id - b.id));
        renderSkills();
        hideSkillEditor();
        focusSkill(saved.id);
        dashboardStatus.textContent = saved.visible ? 'Skill saved and visible.' : 'Skill saved (hidden).';
    } catch (error) {
        showRequestError(error, skillEditorError);
    } finally {
        setBusy(saveSkillButton, 'Saving…', 'Save skill', false);
    }
});

signoutButton.addEventListener('click', () => {
    if (!busy) signOut();
});

// Projects CRUD handlers
newButton.addEventListener('click', () => {
    if (!busy && editor.hidden) showProjectEditor();
});

function handleProjectBack() {
    if (busy) return;
    const previousId = editingProjectId;
    hideProjectEditor();
    focusProject(previousId);
}

closeEditor.addEventListener('click', handleProjectBack);
backProjectEditor.addEventListener('click', handleProjectBack);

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

imageFileInput.addEventListener('change', () => {
    handleImageUpload(imageFileInput, imageUrlInput, editorError, imagePreview, imagePreviewImg);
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

function handleMessageBack() {
    if (busy) return;
    const previousId = editingMessageId;
    hideMessageEditor();
    focusMessage(previousId);
}

closeMessageEditor.addEventListener('click', handleMessageBack);
backMessageEditor.addEventListener('click', handleMessageBack);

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
    const config = {
        project: {
            api: projectsApi,
            list: projects,
            label: 'Delete project',
            done: 'Project deleted.',
            apply: (next, focusId) => {
                projects = next;
                renderProjects();
                focusProject(focusId);
            },
        },
        skill: {
            api: skillsApi,
            list: skills,
            label: 'Delete skill',
            done: 'Skill deleted.',
            apply: (next, focusId) => {
                skills = next;
                renderSkills();
                focusSkill(focusId);
            },
        },
        message: {
            api: contactApi,
            list: messages,
            label: 'Delete message',
            done: 'Message deleted.',
            apply: (next, focusId) => {
                messages = next;
                renderMessages();
                focusMessage(focusId);
            },
        },
    }[type];
    const index = config.list.findIndex((entry) => entry.id === id);

    setBusy(confirmDelete, 'Deleting…', config.label, true);
    cancelDelete.ariaDisabled = 'true';
    try {
        await request(config.api, {
            method: 'DELETE',
            params: { id },
        });
        deleteDialog.close();
        deleteTarget = null;
        const remaining = config.list.filter((entry) => entry.id !== id);
        config.apply(remaining, (remaining[index] ?? remaining.at(-1))?.id);
        dashboardStatus.textContent = config.done;
    } catch (error) {
        showRequestError(error, deleteError);
    } finally {
        setBusy(confirmDelete, 'Deleting…', config.label, false);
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

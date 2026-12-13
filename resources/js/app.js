//

const menuToggle = document.querySelector('.menu-toggle');
const mainNav = document.querySelector('.main-nav');

if (document.querySelector('[data-authenticated-dashboard]')) {
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            window.location.reload();
        }
    });
}

menuToggle?.addEventListener('click', () => {
    const isOpen = mainNav?.classList.toggle('is-open') ?? false;
    menuToggle.setAttribute('aria-expanded', String(isOpen));
    menuToggle.setAttribute('aria-label', isOpen ? 'Tutup navigasi' : 'Buka navigasi');
    menuToggle.textContent = isOpen ? '×' : '☰';
});

document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
    const passwordInput = document.getElementById(toggle.getAttribute('aria-controls'));

    if (!passwordInput) {
        return;
    }

    toggle.addEventListener('click', () => {
        const isVisible = passwordInput.type === 'password';
        passwordInput.type = isVisible ? 'text' : 'password';
        toggle.textContent = isVisible ? 'Sembunyikan' : 'Tampilkan';
        toggle.setAttribute('aria-label', `${isVisible ? 'Sembunyikan' : 'Tampilkan'} kata sandi`);
        toggle.setAttribute('aria-pressed', String(isVisible));
    });
});

document.querySelectorAll('[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

const imageInput = document.querySelector('input[type="file"][name="images[]"]');
const imagePreview = document.querySelector('[data-image-preview]');

imageInput?.addEventListener('change', () => {
    if (!imagePreview) {
        return;
    }

    imagePreview.replaceChildren();
    Array.from(imageInput.files ?? []).slice(0, 8).forEach((file) => {
        const image = document.createElement('img');
        image.alt = `Pratinjau ${file.name}`;
        image.src = URL.createObjectURL(file);
        imagePreview.append(image);
    });
});

document.querySelectorAll('[data-location-button]').forEach((button) => {
    button.addEventListener('click', () => {
        const picker = button.closest('[data-location-picker]');
        const address = button.closest('form')?.querySelector('[data-location-address]');
        const latitude = picker?.querySelector('[data-location-latitude]');
        const longitude = picker?.querySelector('[data-location-longitude]');
        const status = picker?.querySelector('[data-location-status]');

        if (!navigator.geolocation) {
            status.textContent = 'Browser ini tidak mendukung fitur lokasi. Silakan ketik alamat.';
            return;
        }

        button.disabled = true;
        button.textContent = 'Mencari lokasi...';
        navigator.geolocation.getCurrentPosition(
            ({ coords }) => {
                const latitudeValue = coords.latitude.toFixed(7);
                const longitudeValue = coords.longitude.toFixed(7);

                if (latitude && longitude) {
                    latitude.value = latitudeValue;
                    longitude.value = longitudeValue;
                }

                if (address) {
                    address.value = `Lokasi terkini (${latitudeValue}, ${longitudeValue})`;
                }

                button.disabled = false;
                button.textContent = 'Gunakan lokasi terkini';
                status.textContent = latitude && longitude
                    ? 'Koordinat GPS sudah disimpan. Jika alamat diedit, pin peta akan mengikuti alamat baru.'
                    : 'Koordinat GPS ditambahkan ke alamat usaha untuk membantu pemeriksaan lokasi.';
            },
            (error) => {
                button.disabled = false;
                button.textContent = 'Gunakan lokasi terkini';
                status.textContent = error.code === error.PERMISSION_DENIED
                    ? 'Izin lokasi ditolak. Silakan ketik alamat secara manual.'
                    : 'Lokasi tidak dapat diakses. Silakan ketik alamat secara manual.';
            },
            { enableHighAccuracy: true, timeout: 10000 },
        );
    });
});

document.querySelectorAll('[data-location-address]').forEach((address) => {
    const picker = address.closest('form')?.querySelector('[data-location-picker]');
    const latitude = picker?.querySelector('[data-location-latitude]');
    const longitude = picker?.querySelector('[data-location-longitude]');
    const status = picker?.querySelector('[data-location-status]');

    address.addEventListener('input', () => {
        if (!latitude?.value && !longitude?.value) {
            return;
        }

        if (latitude) {
            latitude.value = '';
        }

        if (longitude) {
            longitude.value = '';
        }

        if (status) {
            status.textContent = 'Alamat diubah manual; pin peta akan dicari berdasarkan alamat ini.';
        }
    });
});

const activeFilters = new Map();
const searchInputs = document.querySelectorAll('[data-search-target]');

document.querySelectorAll('[data-filter-group]').forEach((group) => {
    const name = group.dataset.filterGroup;
    activeFilters.set(name, 'all');

    group.querySelectorAll('[data-filter-value]').forEach((button) => {
        button.addEventListener('click', () => {
            group.querySelector('.selected')?.classList.remove('selected');
            button.classList.add('selected');
            activeFilters.set(name, button.dataset.filterValue);
            applyFilters(name);
        });
    });
});

function applyFilters(name) {
    const search = document.querySelector(`[data-search-target="${name}"]`)?.value.toLowerCase().trim() ?? '';
    document.querySelectorAll(`[data-filter-type="${name}"]`).forEach((item) => {
        const matchesStatus = activeFilters.get(name) === 'all' || item.dataset.filterStatus === activeFilters.get(name);
        const matchesSearch = item.dataset.searchText.includes(search);
        item.hidden = !matchesStatus || !matchesSearch;
    });
}

searchInputs.forEach((input) => {
    input.addEventListener('input', () => applyFilters(input.dataset.searchTarget));
});

const adminTabs = document.querySelectorAll('[data-admin-tab]');
const adminPanels = document.querySelectorAll('[data-admin-panel]');

function showAdminPanel(panelId) {
    adminPanels.forEach((panel) => {
        const isSelected = panel.id === panelId;
        panel.hidden = !isSelected;
        panel.classList.toggle('is-active-panel', isSelected);
    });

    adminTabs.forEach((tab) => {
        const isSelected = tab.dataset.adminTab === panelId;
        tab.classList.toggle('active', isSelected);
        tab.setAttribute('aria-selected', String(isSelected));
    });
}

adminTabs.forEach((tab) => {
    tab.addEventListener('click', () => {
        showAdminPanel(tab.dataset.adminTab);
        history.replaceState(null, '', `#${tab.dataset.adminTab}`);
    });
});

if (adminTabs.length > 0) {
    const requestedPanel = window.location.hash.slice(1);
    const selectedTab = Array.from(adminTabs).find((tab) => tab.dataset.adminTab === requestedPanel);
    showAdminPanel(selectedTab?.dataset.adminTab ?? adminTabs[0].dataset.adminTab);
}

const userPanelRoot = document.querySelector('[data-user-panels]');

if (userPanelRoot) {
    const userPanels = userPanelRoot.querySelectorAll('[data-user-panel]');
    const userPanelLinks = document.querySelectorAll('[data-user-panel-target]');
    const panelNames = new Set(Array.from(userPanels, (panel) => panel.dataset.userPanel || panel.id));

    function showUserPanel(panelName) {
        userPanels.forEach((panel) => {
            const isSelected = (panel.dataset.userPanel || panel.id) === panelName;
            panel.hidden = !isSelected;
            panel.classList.toggle('is-active-panel', isSelected);
        });

        userPanelLinks.forEach((link) => {
            link.classList.toggle('active', link.dataset.userPanelTarget === panelName);
        });
    }

    userPanelLinks.forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            const panelName = link.dataset.userPanelTarget;
            showUserPanel(panelName);
            history.replaceState(null, '', `#${panelName}`);
        });
    });

    const requestedPanel = window.location.hash.slice(1);
    const defaultPanel = userPanelRoot.dataset.defaultPanel;
    showUserPanel(panelNames.has(requestedPanel) ? requestedPanel : defaultPanel);
}

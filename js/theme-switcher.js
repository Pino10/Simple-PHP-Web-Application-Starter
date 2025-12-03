// Theme Switcher with localStorage persistence and accessibility
(function() {
    'use strict';

    const THEME_KEY = 'app-theme';
    const POSITION_KEY = 'theme-switcher-position';
    const THEMES = ['light', 'dark', 'high-contrast'];

    // Get saved theme or detect system preference
    function getInitialTheme() {
        const savedTheme = localStorage.getItem(THEME_KEY);

        if (savedTheme && THEMES.includes(savedTheme)) {
            return savedTheme;
        }

        // Check system preference
        if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            return 'dark';
        }

        if (window.matchMedia && window.matchMedia('(prefers-contrast: high)').matches) {
            return 'high-contrast';
        }

        return 'light';
    }

    // Apply theme to document
    function applyTheme(theme) {
        if (theme === 'light') {
            document.documentElement.removeAttribute('data-theme');
        } else {
            document.documentElement.setAttribute('data-theme', theme);
        }

        localStorage.setItem(THEME_KEY, theme);

        // Update active button state
        updateActiveButton(theme);

        // Announce theme change to screen readers
        announceThemeChange(theme);
    }

    // Update active button visual state
    function updateActiveButton(theme) {
        const buttons = document.querySelectorAll('.theme-btn');
        buttons.forEach(btn => {
            if (btn.dataset.theme === theme) {
                btn.classList.add('active');
                btn.setAttribute('aria-pressed', 'true');
            } else {
                btn.classList.remove('active');
                btn.setAttribute('aria-pressed', 'false');
            }
        });
    }

    // Announce theme change to screen readers
    function announceThemeChange(theme) {
        const announcement = document.getElementById('theme-announcement');
        if (announcement) {
            const themeNames = {
                'light': 'Light theme',
                'dark': 'Dark theme',
                'high-contrast': 'High contrast theme'
            };
            announcement.textContent = `${themeNames[theme]} activated`;
        }
    }

    // Get saved position or use default
    function getSavedPosition() {
        const saved = localStorage.getItem(POSITION_KEY);
        if (saved) {
            try {
                return JSON.parse(saved);
            } catch (e) {
                return null;
            }
        }
        return null;
    }

    // Save position to localStorage
    function savePosition(x, y) {
        localStorage.setItem(POSITION_KEY, JSON.stringify({ x, y }));
    }

    // Apply saved position to switcher
    function applyPosition(switcher) {
        const position = getSavedPosition();
        if (position) {
            switcher.style.left = position.x + 'px';
            switcher.style.top = position.y + 'px';
            switcher.style.right = 'auto';
        }
    }

    // Make theme switcher draggable
    function makeDraggable(element) {
        let isDragging = false;
        let currentX;
        let currentY;
        let initialX;
        let initialY;
        let xOffset = 0;
        let yOffset = 0;

        // Create drag handle
        const dragHandle = document.createElement('div');
        dragHandle.className = 'theme-switcher-handle';
        dragHandle.setAttribute('role', 'button');
        dragHandle.setAttribute('aria-label', 'Drag to reposition theme switcher');
        dragHandle.setAttribute('tabindex', '0');
        dragHandle.innerHTML = '⋮⋮';
        dragHandle.title = 'Drag to move';
        element.insertBefore(dragHandle, element.firstChild);

        // Get current position
        const rect = element.getBoundingClientRect();
        const savedPos = getSavedPosition();
        if (savedPos) {
            xOffset = savedPos.x;
            yOffset = savedPos.y;
        } else {
            xOffset = rect.left;
            yOffset = rect.top;
        }

        function dragStart(e) {
            if (e.type === 'touchstart') {
                initialX = e.touches[0].clientX - xOffset;
                initialY = e.touches[0].clientY - yOffset;
            } else {
                initialX = e.clientX - xOffset;
                initialY = e.clientY - yOffset;
            }

            if (e.target === dragHandle || e.target.closest('.theme-switcher-handle')) {
                isDragging = true;
                element.classList.add('dragging');
            }
        }

        function dragEnd(e) {
            if (isDragging) {
                initialX = currentX;
                initialY = currentY;
                isDragging = false;
                element.classList.remove('dragging');

                // Save position
                savePosition(xOffset, yOffset);
            }
        }

        function drag(e) {
            if (isDragging) {
                e.preventDefault();

                if (e.type === 'touchmove') {
                    currentX = e.touches[0].clientX - initialX;
                    currentY = e.touches[0].clientY - initialY;
                } else {
                    currentX = e.clientX - initialX;
                    currentY = e.clientY - initialY;
                }

                xOffset = currentX;
                yOffset = currentY;

                // Constrain to viewport
                const rect = element.getBoundingClientRect();
                const maxX = window.innerWidth - rect.width;
                const maxY = window.innerHeight - rect.height;

                xOffset = Math.max(0, Math.min(xOffset, maxX));
                yOffset = Math.max(0, Math.min(yOffset, maxY));

                setTranslate(xOffset, yOffset, element);
            }
        }

        function setTranslate(xPos, yPos, el) {
            el.style.left = xPos + 'px';
            el.style.top = yPos + 'px';
            el.style.right = 'auto';
        }

        // Keyboard support for drag handle
        dragHandle.addEventListener('keydown', (e) => {
            const step = e.shiftKey ? 50 : 10;
            let moved = false;

            switch(e.key) {
                case 'ArrowUp':
                    yOffset = Math.max(0, yOffset - step);
                    moved = true;
                    break;
                case 'ArrowDown':
                    yOffset = Math.min(window.innerHeight - element.offsetHeight, yOffset + step);
                    moved = true;
                    break;
                case 'ArrowLeft':
                    xOffset = Math.max(0, xOffset - step);
                    moved = true;
                    break;
                case 'ArrowRight':
                    xOffset = Math.min(window.innerWidth - element.offsetWidth, xOffset + step);
                    moved = true;
                    break;
            }

            if (moved) {
                e.preventDefault();
                setTranslate(xOffset, yOffset, element);
                savePosition(xOffset, yOffset);
            }
        });

        // Mouse events
        dragHandle.addEventListener('mousedown', dragStart, false);
        document.addEventListener('mouseup', dragEnd, false);
        document.addEventListener('mousemove', drag, false);

        // Touch events
        dragHandle.addEventListener('touchstart', dragStart, { passive: false });
        document.addEventListener('touchend', dragEnd, false);
        document.addEventListener('touchmove', drag, { passive: false });
    }

    // Create theme switcher UI
    function createThemeSwitcher() {
        const switcher = document.createElement('div');
        switcher.className = 'theme-switcher';
        switcher.setAttribute('role', 'toolbar');
        switcher.setAttribute('aria-label', 'Theme selection');

        const themes = [
            { value: 'light', label: 'Light', icon: '☀️' },
            { value: 'dark', label: 'Dark', icon: '🌙' },
            { value: 'high-contrast', label: 'High Contrast', icon: '◐' }
        ];

        themes.forEach(theme => {
            const button = document.createElement('button');
            button.className = 'theme-btn';
            button.dataset.theme = theme.value;
            button.setAttribute('aria-label', theme.label);
            button.setAttribute('aria-pressed', 'false');
            button.setAttribute('title', `Switch to ${theme.label} theme`);
            button.textContent = theme.icon;

            button.addEventListener('click', () => {
                applyTheme(theme.value);
            });

            switcher.appendChild(button);
        });

        // Add screen reader announcement area
        const announcement = document.createElement('div');
        announcement.id = 'theme-announcement';
        announcement.className = 'sr-only';
        announcement.setAttribute('role', 'status');
        announcement.setAttribute('aria-live', 'polite');
        switcher.appendChild(announcement);

        document.body.appendChild(switcher);

        // Apply saved position
        applyPosition(switcher);

        // Make it draggable
        makeDraggable(switcher);
    }

    // Listen for system theme changes
    function watchSystemTheme() {
        if (window.matchMedia) {
            const darkModeQuery = window.matchMedia('(prefers-color-scheme: dark)');
            const highContrastQuery = window.matchMedia('(prefers-contrast: high)');

            darkModeQuery.addEventListener('change', (e) => {
                if (!localStorage.getItem(THEME_KEY)) {
                    applyTheme(e.matches ? 'dark' : 'light');
                }
            });

            highContrastQuery.addEventListener('change', (e) => {
                if (!localStorage.getItem(THEME_KEY)) {
                    applyTheme(e.matches ? 'high-contrast' : 'light');
                }
            });
        }
    }

    // Keyboard navigation for theme switcher
    function setupKeyboardNavigation() {
        document.addEventListener('keydown', (e) => {
            if (e.target.classList.contains('theme-btn')) {
                const buttons = Array.from(document.querySelectorAll('.theme-btn'));
                const currentIndex = buttons.indexOf(e.target);

                let nextIndex;

                if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
                    e.preventDefault();
                    nextIndex = (currentIndex + 1) % buttons.length;
                    buttons[nextIndex].focus();
                } else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    nextIndex = (currentIndex - 1 + buttons.length) % buttons.length;
                    buttons[nextIndex].focus();
                } else if (e.key === 'Home') {
                    e.preventDefault();
                    buttons[0].focus();
                } else if (e.key === 'End') {
                    e.preventDefault();
                    buttons[buttons.length - 1].focus();
                }
            }
        });
    }

    // Initialize on DOM load
    function init() {
        // Apply initial theme immediately (before DOMContentLoaded to prevent flash)
        const initialTheme = getInitialTheme();
        applyTheme(initialTheme);

        // Create UI when DOM is ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => {
                createThemeSwitcher();
                setupKeyboardNavigation();
                watchSystemTheme();
            });
        } else {
            createThemeSwitcher();
            setupKeyboardNavigation();
            watchSystemTheme();
        }
    }

    // Start initialization
    init();

    // Expose theme API globally if needed
    window.ThemeSwitcher = {
        getTheme: () => localStorage.getItem(THEME_KEY) || 'light',
        setTheme: applyTheme,
        getThemes: () => THEMES,
        resetPosition: () => {
            localStorage.removeItem(POSITION_KEY);
            const switcher = document.querySelector('.theme-switcher');
            if (switcher) {
                switcher.style.left = '';
                switcher.style.top = '';
                switcher.style.right = '20px';
            }
        }
    };
})();

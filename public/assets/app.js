/* Folio: progressive enhancement only. All core navigation and forms work without JS. */
(() => {
  'use strict';

  document.documentElement.classList.add('js');
  const base = document.body.dataset.base || '';
  const sidebar = document.querySelector('.sidebar');
  const menu = document.querySelector('.menu-toggle');

  if (sidebar && menu) {
    const setMenu = (open) => {
      sidebar.classList.toggle('is-open', open);
      menu.setAttribute('aria-expanded', String(open));
      menu.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
    };
    menu.addEventListener('click', () => setMenu(menu.getAttribute('aria-expanded') !== 'true'));
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
        setMenu(false);
        menu.focus();
      }
    });
    document.addEventListener('click', (event) => {
      if (!sidebar.contains(event.target)) setMenu(false);
    });
  }

  document.querySelectorAll('.flash-dismiss').forEach((button) => {
    button.addEventListener('click', () => button.closest('.flash')?.remove());
  });

  document.querySelectorAll('[data-password-target]').forEach((button) => {
    const input = document.getElementById(button.dataset.passwordTarget);
    if (!input) return;
    button.addEventListener('click', () => {
      const visible = input.type === 'password';
      input.type = visible ? 'text' : 'password';
      button.textContent = visible ? 'Hide' : 'Show';
      button.setAttribute('aria-pressed', String(visible));
      button.setAttribute('aria-label', `${visible ? 'Hide' : 'Show'} ${input.name === 'confirm_password' ? 'confirmation password' : 'password'}`);
    });
  });

  const input = document.getElementById('search');
  const list = document.getElementById('suggestions');
  if (!input || !list) return;

  let timer = null;
  let controller = null;
  let requestVersion = 0;
  let selectedIndex = -1;
  let suggestions = [];
  let composing = false;
  let dismissed = false;

  const close = () => {
    list.hidden = true;
    input.setAttribute('aria-expanded', 'false');
    input.removeAttribute('aria-activedescendant');
    selectedIndex = -1;
    list.querySelectorAll('[aria-selected]').forEach((button) => button.setAttribute('aria-selected', 'false'));
  };

  const cancelRequest = () => {
    if (timer !== null) window.clearTimeout(timer);
    timer = null;
    if (controller) controller.abort();
    controller = null;
    requestVersion += 1;
    input.removeAttribute('aria-busy');
  };

  const openBook = (suggestion) => {
    // IDs are the only data used in the route; titles/authors never become markup.
    if (!suggestion || !/^\d+$/.test(String(suggestion.id))) return;
    window.location.assign(`${base}/index.php?page=book&id=${encodeURIComponent(String(suggestion.id))}`);
  };

  const select = (index) => {
    const buttons = list.querySelectorAll('.suggestion');
    if (!buttons.length) return;
    selectedIndex = (index + buttons.length) % buttons.length;
    buttons.forEach((button, i) => button.setAttribute('aria-selected', String(i === selectedIndex)));
    input.setAttribute('aria-activedescendant', buttons[selectedIndex].id);
    buttons[selectedIndex].scrollIntoView({ block: 'nearest' });
  };

  const render = (items) => {
    list.replaceChildren();
    suggestions = items.filter((item) => item && /^\d+$/.test(String(item.id)) && typeof item.title === 'string' && typeof item.author === 'string').slice(0, 8);
    selectedIndex = -1;
    input.removeAttribute('aria-activedescendant');
    if (!suggestions.length || document.activeElement !== input || dismissed) {
      close();
      return;
    }
    suggestions.forEach((suggestion, index) => {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'suggestion';
      button.id = `suggestion-${index}`;
      button.setAttribute('role', 'option');
      button.setAttribute('aria-label', `${suggestion.title} by ${suggestion.author}`);
      button.setAttribute('aria-selected', 'false');
      button.tabIndex = -1;
      const title = document.createElement('span');
      title.className = 'suggestion-title';
      title.textContent = suggestion.title;
      const author = document.createElement('span');
      author.className = 'suggestion-author';
      author.textContent = suggestion.author;
      button.append(title, author);
      // Keep keyboard focus on the combobox while the pointer selects an option.
      button.addEventListener('mousedown', (event) => event.preventDefault());
      button.addEventListener('click', () => openBook(suggestion));
      button.addEventListener('mouseenter', () => select(index));
      list.append(button);
    });
    list.hidden = false;
    input.setAttribute('aria-expanded', 'true');
  };

  const requestSuggestions = async (query, version) => {
    controller = new AbortController();
    const signal = controller.signal;
    input.setAttribute('aria-busy', 'true');
    try {
      const response = await fetch(`${base}/index.php?page=autocomplete&q=${encodeURIComponent(query)}`, {
        signal,
        headers: { Accept: 'application/json' },
        credentials: 'same-origin'
      });
      if (!response.ok) throw new Error('Autocomplete unavailable');
      const payload = await response.json();
      if (version !== requestVersion || signal.aborted || input.value.trim() !== query) return;
      render(Array.isArray(payload.suggestions) ? payload.suggestions : []);
    } catch (error) {
      if (error.name !== 'AbortError' && version === requestVersion) {
        list.replaceChildren();
        suggestions = [];
        close();
      }
      // Search is still available through the normal GET form if the network fails.
    } finally {
      if (version === requestVersion) {
        input.removeAttribute('aria-busy');
        controller = null;
      }
    }
  };

  const schedule = () => {
    cancelRequest();
    close();
    dismissed = false;
    const query = input.value.trim();
    if (composing || query.length < 2) {
      list.replaceChildren();
      suggestions = [];
      return;
    }
    const version = requestVersion;
    timer = window.setTimeout(() => {
      timer = null;
      requestSuggestions(query, version);
    }, 240);
  };

  input.addEventListener('input', schedule);
  input.addEventListener('compositionstart', () => {
    composing = true;
    cancelRequest();
    close();
  });
  input.addEventListener('compositionend', () => {
    composing = false;
    schedule();
  });
  input.addEventListener('keydown', (event) => {
    if (event.isComposing || composing) return;
    if (event.key === 'Escape') {
      dismissed = true;
      cancelRequest();
      close();
      return;
    }
    if (list.hidden || !suggestions.length) return;
    if (event.key === 'ArrowDown') {
      event.preventDefault();
      select(selectedIndex + 1);
    } else if (event.key === 'ArrowUp') {
      event.preventDefault();
      select(selectedIndex < 0 ? suggestions.length - 1 : selectedIndex - 1);
    } else if (event.key === 'Enter' && selectedIndex >= 0) {
      event.preventDefault();
      openBook(suggestions[selectedIndex]);
    } else if (event.key === 'Tab') {
      close();
    }
  });
  input.addEventListener('blur', () => {
    window.setTimeout(() => {
      if (!list.contains(document.activeElement)) close();
    }, 150);
  });
  document.addEventListener('click', (event) => {
    if (event.target !== input && !list.contains(event.target)) {
      dismissed = true;
      cancelRequest();
      close();
    }
  });
  input.form?.addEventListener('submit', () => {
    cancelRequest();
    close();
  });
})();

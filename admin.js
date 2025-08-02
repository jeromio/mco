const aside = document.querySelector('aside');
if (window.innerWidth < 1000 || localStorage.getItem('admin_menu') == 'minimal') {
    aside.classList.add('minimal');
}
if (window.innerWidth < 1000) {
    document.addEventListener('click', event => {
        if (!aside.classList.contains('minimal') && !event.target.closest('aside') && !event.target.closest('.responsive-toggle') && window.innerWidth < 1000) {
            aside.classList.add('minimal');
        }
    });
}
window.addEventListener('resize', () => {
    if (window.innerWidth < 1000) {
        aside.classList.add('minimal');
    } else if (localStorage.getItem('admin_menu') == 'normal') {
        aside.classList.remove('minimal');
    }
});
document.querySelector('.responsive-toggle').onclick = event => {
    event.preventDefault();
    if (aside.classList.contains('minimal')) {
        aside.classList.remove('minimal');
        localStorage.setItem('admin_menu', 'normal');
    } else {
        aside.classList.add('minimal');
        localStorage.setItem('admin_menu', 'minimal');
    }
};
document.querySelectorAll('.tabs a').forEach((tab_link, tab_link_index) => {
    tab_link.onclick = event => {
        event.preventDefault();
        document.querySelectorAll('.tabs a').forEach(tab_link => tab_link.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach((tab_content, tab_content_index) => {
            if (tab_link_index == tab_content_index) {
                tab_link.classList.add('active');
                tab_content.style.display = 'block';
            } else {
                tab_content.style.display = 'none';
            }
        });
    };
});
if (document.querySelector('.filters a')) {
    let filtersList = document.querySelector('.filters .list');
    let filtersListStyle = window.getComputedStyle(filtersList);
    document.querySelector('.filters a').onclick = event => {
        event.preventDefault();
        if (filtersListStyle.display == 'none') {
            filtersList.style.display = 'flex';
        } else {
            filtersList.style.display = 'none';
        }
    };
    document.addEventListener('click', event => {
        if (!event.target.closest('.filters')) {
            filtersList.style.display = 'none';
        }
    });
}
document.querySelectorAll('.table-dropdown').forEach(dropdownElement => {
    dropdownElement.onclick = event => {
        event.preventDefault();
        let dropdownItems = dropdownElement.querySelector('.table-dropdown-items');
        let contextMenu = document.querySelector('.table-dropdown-items-context-menu');
        if (!contextMenu) {
            contextMenu = document.createElement('div');
            contextMenu.classList.add('table-dropdown-items', 'table-dropdown-items-context-menu');
            document.addEventListener('click', event => {
                if (contextMenu.classList.contains('show') && !event.target.closest('.table-dropdown-items-context-menu') && !event.target.closest('.table-dropdown')) {
                    contextMenu.classList.remove('show');
                }
            });
        }
        contextMenu.classList.add('show');
        contextMenu.innerHTML = dropdownItems.innerHTML;
        contextMenu.style.position = 'absolute';
        let width = window.getComputedStyle(dropdownItems).width ? parseInt(window.getComputedStyle(dropdownItems).width) : 0;
        contextMenu.style.left = (event.pageX-width) + 'px';
        contextMenu.style.top = event.pageY + 'px';
        document.body.appendChild(contextMenu);
    };
});
document.body.addEventListener('click', event => {
    if (!event.target.closest('.multiselect')) {
        document.querySelectorAll('.multiselect .list').forEach(element => element.style.display = 'none');
    } 
});
document.querySelectorAll('.multiselect').forEach(element => {
    let updateList = () => {
        element.querySelectorAll('.item').forEach(item => {
            element.querySelectorAll('.list span').forEach(newItem => {
                if (item.dataset.value == newItem.dataset.value) {
                    newItem.style.display = 'none';
                }
            });
            item.querySelector('.remove').onclick = () => {
                element.querySelector('.list span[data-value="' + item.dataset.value + '"]').style.display = 'flex';
                item.querySelector('.remove').parentElement.remove();
            };
        });
        if (element.querySelectorAll('.item').length > 0) {
            element.querySelector('.search').placeholder = '';
        }
    };
    element.onclick = () => element.querySelector('.search').focus();
    element.querySelector('.search').onfocus = () => element.querySelector('.list').style.display = 'flex';
    element.querySelector('.search').onclick = () => element.querySelector('.list').style.display = 'flex';
    element.querySelector('.search').onkeyup = () => {
        element.querySelector('.list').style.display = 'flex';
        element.querySelectorAll('.list span').forEach(item => {
            item.style.display = item.innerText.toLowerCase().includes(element.querySelector('.search').value.toLowerCase()) ? 'flex' : 'none';
        });
        updateList();
    };
    element.querySelectorAll('.list span').forEach(item => item.onclick = () => {
        item.style.display = 'none';
        let html = `
            <span class="item" data-value="${item.dataset.value}">
                <i class="remove">&times;</i>${item.innerText}
                <input type="hidden" name="${element.dataset.name}" value="${item.dataset.value}">    
            </span>
        `;
        if (element.querySelector('.item')) {
            let ele = element.querySelectorAll('.item');
            ele = ele[ele.length-1];
            ele.insertAdjacentHTML('afterend', html);                          
        } else {
            element.insertAdjacentHTML('afterbegin', html);
        }
        element.querySelector('.search').value = '';
        updateList();
    });
    updateList();
});
document.querySelectorAll('.msg').forEach(element => {
    element.querySelector('.close').onclick = () => {
        element.remove();
        history.replaceState && history.replaceState(null, '', location.pathname + location.search.replace(/[\?&]success_msg=[^&]+/, '').replace(/^&/, '?') + location.hash);
        history.replaceState && history.replaceState(null, '', location.pathname + location.search.replace(/[\?&]error_msg=[^&]+/, '').replace(/^&/, '?') + location.hash);
    };
});
if (location.search.includes('success_msg') || location.search.includes('error_msg')) {
    history.replaceState && history.replaceState(null, '', location.pathname + location.search.replace(/[\?&]success_msg=[^&]+/, '').replace(/^&/, '?') + location.hash);
    history.replaceState && history.replaceState(null, '', location.pathname + location.search.replace(/[\?&]error_msg=[^&]+/, '').replace(/^&/, '?') + location.hash);
}
class MultiSelect {

    constructor(element, options = {}) {
        let defaults = {
            placeholder: 'Select item(s)',
            max: null,
            search: true,
            selectAll: true,
            listAll: true,
            closeListOnItemSelect: false,
            name: '',
            width: '',
            height: '',
            dropdownWidth: '',
            dropdownHeight: '',
            data: [],
            onChange: function() {},
            onSelect: function() {},
            onUnselect: function() {}
        };

        this.options = Object.assign(defaults, options);
        this.selectElement = typeof element === 'string' ? document.querySelector(element) : element;

        for (const prop in this.selectElement.dataset) {
            if (this.options[prop] !== undefined) {
                this.options[prop] = this.selectElement.dataset[prop];
            }
        }

        this.name = this.selectElement.getAttribute('name') ? this.selectElement.getAttribute('name') : 'multi-select-' + Math.floor(Math.random() * 1000000);

        if (!this.options.data.length) {
            let options = this.selectElement.querySelectorAll('option');
            for (let i = 0; i < options.length; i++) {
                this.options.data.push({
                    value: options[i].value,
                    text: options[i].innerHTML,
                    selected: options[i].selected,
                    html: options[i].getAttribute('data-html')
                });
            }
        }

        this.element = this._template();
        this.selectElement.replaceWith(this.element);
        this._updateHeader();
        this._eventHandlers();
    }

    _template() {
        let optionsHTML = this.data.map(item => `
            <div class="multi-select-option${item.selected ? ' multi-select-selected' : ''}" data-value="${item.value}">
                <span class="multi-select-option-radio"></span>
                <span class="multi-select-option-text">${item.html ? item.html : item.text}</span>
            </div>
        `).join('');

        let selectAllHTML = (this.options.selectAll === true || this.options.selectAll === 'true') ? `
            <div class="multi-select-all">
                <span class="multi-select-option-radio"></span>
                <span class="multi-select-option-text">Select all</span>
            </div>` : '';

        let template = `
            <div class="multi-select ${this.name}"${this.selectElement.id ? ` id="${this.selectElement.id}"` : ''} style="${this.width ? `width:${this.width};` : ''}${this.height ? `height:${this.height};` : ''}">
                <div class="multi-select-hidden-inputs">
                    ${this.selectedValues.map(value => `<input type="hidden" name="${this.name}[]" value="${value}">`).join('')}
                </div>
                <div class="multi-select-header" style="${this.width ? `width:${this.width};` : ''}${this.height ? `height:${this.height};` : ''}">
                    <span class="multi-select-header-max">${this.options.max ? `${this.selectedValues.length}/${this.options.max}` : ''}</span>
                    <span class="multi-select-header-placeholder">${this.placeholder}</span>
                </div>
                <div class="multi-select-options" style="${this.options.dropdownWidth ? `width:${this.options.dropdownWidth};` : ''}${this.options.dropdownHeight ? `height:${this.options.dropdownHeight};` : ''}">
                    ${(this.options.search === true || this.options.search === 'true') ? '<input type="text" class="multi-select-search" placeholder="Search...">' : ''}
                    ${selectAllHTML}
                    ${optionsHTML}
                </div>
            </div>
        `;
        const element = document.createElement('div');
        element.innerHTML = template.trim();
        return element.firstChild;
    }

    _handleOptionClick(option) {
        const dataItem = this.data.find(d => d.value == option.dataset.value);
        if (!dataItem) return;

        const isSelected = option.classList.contains('multi-select-selected');
        const hiddenInputsContainer = this.element.querySelector('.multi-select-hidden-inputs');

        if (!isSelected) {
            if (this.options.max && this.selectedValues.length >= this.options.max) return;
            option.classList.add('multi-select-selected');
            dataItem.selected = true;
            hiddenInputsContainer.insertAdjacentHTML('beforeend', `<input type="hidden" name="${this.name}[]" value="${dataItem.value}">`);
            this.options.onSelect(dataItem.value, dataItem.text, option);
        } else {
            option.classList.remove('multi-select-selected');
            dataItem.selected = false;
            const inputToRemove = hiddenInputsContainer.querySelector(`input[value="${dataItem.value}"]`);
            if (inputToRemove) {
                inputToRemove.remove();
            }
            this.options.onUnselect(dataItem.value, dataItem.text, option);
        }

        this._updateHeader();
        this.options.onChange(dataItem.value, dataItem.text, option);

        if (this.options.closeListOnItemSelect) {
            this.element.querySelector('.multi-select-header').classList.remove('multi-select-header-active');
        }
    }

    _eventHandlers() {
        const headerElement = this.element.querySelector('.multi-select-header');

        this.element.querySelector('.multi-select-options').addEventListener('click', (e) => {
            const option = e.target.closest('.multi-select-option');
            if (option) {
                this._handleOptionClick(option);
            }
        });

        headerElement.onclick = () => headerElement.classList.toggle('multi-select-header-active');

        if (this.options.search) {
            this.element.querySelector('.multi-select-search').oninput = (e) => {
                const searchTerm = e.target.value.toLowerCase();
                this.element.querySelectorAll('.multi-select-option').forEach(option => {
                    const text = option.querySelector('.multi-select-option-text').innerHTML.toLowerCase();
                    option.style.display = text.includes(searchTerm) ? 'flex' : 'none';
                });
            };
        }

        if (this.options.selectAll) {
            const selectAllButton = this.element.querySelector('.multi-select-all');
            selectAllButton.onclick = (e) => {
                e.stopPropagation();
                const isAllSelected = selectAllButton.classList.contains('multi-select-selected');
                this.element.querySelectorAll('.multi-select-option').forEach(option => {
                    const isSelected = option.classList.contains('multi-select-selected');
                    if (((!isAllSelected && !isSelected) || (isAllSelected && isSelected)) && option.style.display !== 'none') {
                        this._handleOptionClick(option);
                    }
                });
            };
        }
        
        document.addEventListener('click', (event) => {
            if (!event.target.closest(`.${this.name.split(' ').join('.')}`)) {
                headerElement.classList.remove('multi-select-header-active');
            }
        });
    }

    _updateHeader() {
        const headerElement = this.element.querySelector('.multi-select-header');
        headerElement.querySelectorAll('.multi-select-header-option, .multi-select-header-placeholder').forEach(el => el.remove());

        const selected = this.selectedItems;

        if (selected.length === 0) {
            headerElement.insertAdjacentHTML('afterbegin', `<span class="multi-select-header-placeholder">${this.placeholder}</span>`);
        } else if (this.options.listAll) {
            const optionsHTML = selected.map(item => `<span class="multi-select-header-option" data-value="${item.value}">${item.html || item.text}</span>`).join('');
            headerElement.insertAdjacentHTML('afterbegin', optionsHTML);
        } else {
            headerElement.insertAdjacentHTML('afterbegin', `<span class="multi-select-header-option">${selected.length} selected</span>`);
        }

        if (this.options.max) {
            this.element.querySelector('.multi-select-header-max').innerHTML = `${selected.length}/${this.options.max}`;
        }
        
        const selectAllButton = this.element.querySelector('.multi-select-all');
        if (selectAllButton) {
            const allVisibleOptions = Array.from(this.element.querySelectorAll('.multi-select-option')).filter(opt => opt.style.display !== 'none');
            const allVisibleSelected = allVisibleOptions.every(opt => opt.classList.contains('multi-select-selected'));
            if (allVisibleOptions.length > 0 && allVisibleSelected) {
                selectAllButton.classList.add('multi-select-selected');
            } else {
                selectAllButton.classList.remove('multi-select-selected');
            }
        }
    }

    addItem(item) {
        if (!item || typeof item.value === 'undefined' || typeof item.text === 'undefined') {
            console.error('Item must be an object with at least "value" and "text" properties.');
            return;
        }

        const newItemData = {
            value: item.value,
            text: item.text,
            selected: item.selected || false,
            html: item.html || null
        };
        this.data.push(newItemData);

        const optionHTML = `
            <div class="multi-select-option" data-value="${newItemData.value}">
                <span class="multi-select-option-radio"></span>
                <span class="multi-select-option-text">${newItemData.html || newItemData.text}</span>
            </div>
        `;
        
        const optionsContainer = this.element.querySelector('.multi-select-options');
        optionsContainer.insertAdjacentHTML('beforeend', optionHTML);

        if (newItemData.selected) {
            const newOptionElement = optionsContainer.lastElementChild;
            if (newOptionElement) {
                this._handleOptionClick(newOptionElement);
            }
        }
    }

    selectItemByValue(value) {
        const valueAsString = String(value);
        const optionElement = this.element.querySelector(`.multi-select-option[data-value="${valueAsString}"]`);

        if (!optionElement) {
            console.warn(`MultiSelect: No item found with value "${valueAsString}".`);
            return;
        }

        const isSelected = optionElement.classList.contains('multi-select-selected');
        if (!isSelected) {
            this._handleOptionClick(optionElement);
        }
    }

    get selectedValues() { return this.data.filter(d => d.selected).map(d => d.value); }
    get selectedItems() { return this.data.filter(d => d.selected); }
    get data() { return this.options.data; }
    set data(value) { this.options.data = value; }
    get element() { return this.options.element; }
    set element(value) { this.options.element = value; }
    get placeholder() { return this.options.placeholder; }
    set placeholder(value) { this.options.placeholder = value; }
    get name() { return this.options.name; }
    set name(value) { this.options.name = value; }
    get width() { return this.options.width; }
    set width(value) { this.options.width = value; }
    get height() { return this.options.height; }
    set height(value) { this.options.height = value; }
}

document.querySelectorAll('[data-multi-select]').forEach(select => new MultiSelect(select));
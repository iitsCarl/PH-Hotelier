// FontAwesomeInsert.js
// CKEditor 5 – Insertion d’icônes (noms Font Awesome dessinés par Phosphor, public/common/icons)
import { Plugin, Command } from 'ckeditor5';
import {
  ButtonView, View, createDropdown,
  FocusCycler, ViewCollection, FocusTracker, KeystrokeHandler
} from 'ckeditor5';
import { toWidget } from 'ckeditor5';

// Icônes (FA6)
const FONTAWESOME_ICONS = [
  { name: 'House',              class: 'fa-light fa-house' },
  { name: 'User',               class: 'fa-light fa-user' },
  { name: 'Heart',              class: 'fa-light fa-heart' },
  { name: 'Star',               class: 'fa-light fa-star' },
  { name: 'Envelope',           class: 'fa-light fa-envelope' },
  { name: 'Phone',              class: 'fa-light fa-phone' },
  { name: 'Map pin',            class: 'fa-light fa-location-dot' },
  { name: 'Calendar',           class: 'fa-light fa-calendar' },
  { name: 'Clock',              class: 'fa-light fa-clock' },
  { name: 'Magnifying glass',   class: 'fa-light fa-magnifying-glass' },
  { name: 'Gear',               class: 'fa-light fa-gear' },
  { name: 'Shopping cart',      class: 'fa-light fa-cart-shopping' },
  { name: 'Check mark',         class: 'fa-light fa-check' },
  { name: 'X mark',             class: 'fa-light fa-xmark' },
  { name: 'Information',        class: 'fa-light fa-circle-info' },
  { name: 'Warning triangle',   class: 'fa-light fa-triangle-exclamation' },
  { name: 'Right arrow',        class: 'fa-light fa-arrow-right' },
  { name: 'Left arrow',         class: 'fa-light fa-arrow-left' },
  { name: 'Open book',          class: 'fa-light fa-book-open' },
  { name: 'Download',           class: 'fa-light fa-download' },
  { name: 'Upload',             class: 'fa-light fa-upload' },
  { name: 'Share',              class: 'fa-light fa-share-nodes' },
  { name: 'Link',               class: 'fa-light fa-link' },
  { name: 'Image',              class: 'fa-light fa-image' },
  { name: 'Video camera',       class: 'fa-light fa-video' },
  { name: 'File',               class: 'fa-light fa-file' },
  { name: 'Folder',             class: 'fa-light fa-folder' },
  { name: 'Printer',            class: 'fa-light fa-print' },
  { name: 'Edit',               class: 'fa-light fa-pen-to-square' },
  { name: 'Trash can',          class: 'fa-light fa-trash' },
  { name: 'Plus sign',          class: 'fa-light fa-plus' },
  { name: 'Minus sign',         class: 'fa-light fa-minus' },
  { name: 'Menu',               class: 'fa-light fa-bars' },
  { name: 'Globe',              class: 'fa-light fa-globe' },
  { name: 'Tag',                class: 'fa-light fa-tag' },
  { name: 'Speech bubble',      class: 'fa-light fa-comment' },
  { name: 'Bell',               class: 'fa-light fa-bell' },
  { name: 'Closed padlock',     class: 'fa-light fa-lock' },
  { name: 'Open padlock',       class: 'fa-light fa-unlock' },
  { name: 'Thumbs up',          class: 'fa-light fa-thumbs-up' },
  { name: 'Thumbs down',        class: 'fa-light fa-thumbs-down' },

  // 🔥 Additions for hotels / services
  { name: 'Accessibility',      class: 'fa-light fa-universal-access' },
  { name: 'Group of people',    class: 'fa-light fa-people-group' },
  { name: 'Family',             class: 'fa-light fa-family' },
  { name: 'Open door',          class: 'fa-light fa-door-open' },
  { name: 'Bed',                class: 'fa-light fa-bed' },
  { name: 'Bed, front view',    class: 'fa-light fa-bed-front' },
  { name: 'Bathtub',            class: 'fa-light fa-bath' },
  { name: 'Air conditioner',    class: 'fa-light fa-air-conditioner' },
  { name: 'Swimmer',            class: 'fa-light fa-person-swimming' },
  { name: 'Service bell',       class: 'fa-light fa-bell-concierge' },
  { name: 'Cutlery',            class: 'fa-light fa-utensils' },
  { name: 'Fork and knife',     class: 'fa-light fa-fork-knife' },
  { name: 'Wine glass',         class: 'fa-light fa-wine-glass' },
  { name: 'Parking sign',       class: 'fa-light fa-parking' },
  { name: 'Car',                class: 'fa-light fa-car' },
  { name: 'Bus',                class: 'fa-light fa-bus' },
  { name: 'Airplane',           class: 'fa-light fa-plane' },
  { name: 'Train',              class: 'fa-light fa-train' },
  { name: 'Credit card',        class: 'fa-light fa-credit-card' },
  { name: 'Wi-Fi',              class: 'fa-light fa-wifi' },
  { name: 'Music note',         class: 'fa-light fa-music' },

  // 🚀 Popular & symbolic icons
  { name: 'Mountain and sun',   class: 'fa-light fa-mountain-sun' },
  { name: 'Rocket',             class: 'fa-light fa-rocket' },
  { name: 'Gem',                class: 'fa-light fa-gem' },
  { name: 'Lightning bolt',     class: 'fa-light fa-bolt' },
  { name: 'Right chevron',      class: 'fa-light fa-chevron-right' },
  { name: 'Left chevron',       class: 'fa-light fa-chevron-left' },
  { name: 'Up chevron',         class: 'fa-light fa-chevron-up' },
  { name: 'Down chevron',       class: 'fa-light fa-chevron-down' },
  { name: 'Circled check mark', class: 'fa-light fa-circle-check' },
  { name: 'Circled X',          class: 'fa-light fa-circle-xmark' },
  { name: 'Gift',               class: 'fa-light fa-gift' }
];


// SVG du bouton toolbar (indépendant de FA)
const PLUGIN_SVG = '<svg viewBox="0 0 20 20" width="20" height="20" xmlns="http://www.w3.org/2000/svg"><path d="M10 2 3 7v6l7 5 7-5V7l-7-5zm0 2.5L15 8v4.5l-5 3.6-5-3.6V8l5-3.5z"/></svg>';

// Names of the icons in the language of the administration: the texts EDITOR_ICON_<ICON> (EDITOR_ICON_ARROW_RIGHT
// for fa-arrow-right), given by the form; the English names of the list otherwise. They were English everywhere, and
// the button said "Icône" whatever the language.
const ADMIN_MESSAGES = (window.PandaoAdmin && window.PandaoAdmin.messages) || {};
const ICON_LABEL = ADMIN_MESSAGES.editorIcon || 'Icon';
const iconName = icon => {
  const key = 'EDITOR_ICON_' + icon.class.split(' ').pop().replace(/^fa-/, '').toUpperCase().replace(/-/g, '_');
  return (ADMIN_MESSAGES.editorIconNames || {})[key] || icon.name;
};

// ===== Grille d’icônes =====
class FontAwesomeGridView extends View {
  constructor(locale) {
    super(locale);

    this.iconButtons  = this._createIconButtons();
    this.focusables   = new ViewCollection();
    this.focusTracker = new FocusTracker();
    this.keystrokes   = new KeystrokeHandler();

    this.setTemplate({
      tag: 'div',
      attributes: {
        class: ['ck', 'ck-fontawesome-grid'],
        tabindex: '-1',
        style: {
          maxHeight: '400px',
          overflow: 'auto',
          padding: '10px',
          display: 'grid',
          gridTemplateColumns: 'repeat(8, 1fr)',
          gap: '8px'
        }
      },
      children: this.iconButtons
    });

    this.iconButtons.forEach(btn => this.focusables.add(btn));
  }

  render() {
    super.render();
    this.iconButtons.forEach(btn => this.focusTracker.add(btn.element));
    this.keystrokes.listenTo(this.element);
    this._focusCycler = new FocusCycler({
      focusables: this.focusables,
      focusTracker: this.focusTracker,
      keystrokeHandler: this.keystrokes,
      actions: { focusPrevious: 'shift + tab', focusNext: 'tab' }
    });
  }

  destroy() {
    super.destroy();
    this.focusTracker.destroy();
    this.keystrokes.destroy();
  }

  focus() {
    if (this.iconButtons.length) this.iconButtons[0].focus();
  }

  _createIconButtons() {
    return FONTAWESOME_ICONS.map(icon => {
      const buttonView = new ButtonView(this.locale);

      const name = iconName(icon);
      buttonView.set({
        label: name,
        withText: false,
        tooltip: name
      });

      buttonView.extendTemplate({
        attributes: {
          class: ['ck-fontawesome-button'],
          style: {
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            width: '40px',
            height: '40px',
            padding: '0',
            border: '1px solid #c4c4c4',
            borderRadius: '2px',
            background: '#fff',
            cursor: 'pointer',
            fontSize: '18px',
            transition: 'all 0.2s'
          }
        }
      });

      buttonView.iconClass = icon.class;

      buttonView.on('render', () => {
        const i = document.createElement('i');
        i.className = icon.class;
        i.setAttribute('aria-hidden', 'true');
        // Anti-"carrés" : force la police des icônes dans l’UI de CK
        i.style.cssText = `
          font-family: "Pandao Icons",Arial,Helvetica,sans-serif;
          font-weight: normal;
          font-style: normal;
          -webkit-font-smoothing: antialiased;
          -moz-osx-font-smoothing: grayscale;
          font-size: 18px;
          line-height: 1;
        `;
        buttonView.element.appendChild(i);

        const el = buttonView.element;
        el.addEventListener('mouseenter', () => {
          el.style.background = '#f0f0f0'; el.style.borderColor = '#999';
        });
        el.addEventListener('mouseleave', () => {
          el.style.background = '#fff'; el.style.borderColor = '#c4c4c4';
        });
      });

      return buttonView;
    });
  }
}

// ===== UI dropdown =====
class FontAwesomeInsertUI extends Plugin {
  init() {
    const editor = this.editor;

    editor.ui.componentFactory.add('fontAwesome', locale => {
      const dropdownView = createDropdown(locale);

      dropdownView.buttonView.set({
        label: ICON_LABEL,
        icon: PLUGIN_SVG,          // ← icône du bouton (ne dépend pas de FA)
        tooltip: true
      });

      const gridView = new FontAwesomeGridView(locale);
      dropdownView.panelView.children.add(gridView);

      gridView.iconButtons.forEach(buttonView => {
        this.listenTo(buttonView, 'execute', () => {
          const cmd = editor.commands.get('insertFontAwesome');
          if (cmd?.isEnabled) cmd.execute({ iconClass: buttonView.iconClass });
          dropdownView.isOpen = false;
          editor.editing.view.focus();
        });
      });

      return dropdownView;
    });
  }
}

// ===== Commande + conversions =====
class FontAwesomeInsertCommand extends Plugin {
  init() {
    const editor = this.editor;

    // Modèle
    editor.model.schema.register('fontAwesomeIcon', {
      inheritAllFrom: '$inlineObject',
      allowAttributes: ['iconClass']
    });

    // UPCAST 1/2 : wrapper (priorité max)
    editor.conversion.for('upcast').elementToElement({
      view: { name: 'span', classes: 'fa-icon-wrapper' },
      model: (viewElement, { writer }) => {
        let iconClass = '';
        for (const child of viewElement.getChildren()) {
          if (child.is?.('element', 'i')) {
            iconClass = child.getAttribute('class') || '';
            break;
          }
        }
        if (!iconClass) return null;  // ← sécurité : pas d’élément => pas d’<i> vide
        return writer.createElement('fontAwesomeIcon', { iconClass });
      },
      converterPriority: 'highest'
    });

    // UPCAST 2/2 : <i class="fa-..."> nu (priorité basse)
    editor.conversion.for('upcast').elementToElement({
      view: { name: 'i', classes: /^fa-/ },
      model: (viewElement, { writer }) => {
        const iconClass = viewElement.getAttribute('class') || '';
        if (!iconClass) return null; // ← sécurité
        return writer.createElement('fontAwesomeIcon', { iconClass });
      },
      converterPriority: 'low'
    });

    // EDITING downcast (widget inline)
    editor.conversion.for('editingDowncast').elementToElement({
      model: 'fontAwesomeIcon',
      view: (modelElement, { writer }) => {
        const iconClass = modelElement.getAttribute('iconClass');
        if (!iconClass) {
          // Ne rien rendre si classe absente
          return writer.createContainerElement('span', { class: 'fa-icon-wrapper' });
        }
        const wrapper = writer.createContainerElement('span', {
          class: 'fa-icon-wrapper',
          style: 'display:inline-block;'
        });
        const iconView = writer.createEmptyElement('i', { class: iconClass, 'aria-hidden': 'true' });
        writer.insert(writer.createPositionAt(wrapper, 0), iconView);
        return toWidget(wrapper, writer, { label: ICON_LABEL });
      }
    });

    // DATA downcast : un seul wrapper + un seul <i>
    editor.conversion.for('dataDowncast').elementToElement({
      model: 'fontAwesomeIcon',
      view: (modelElement, { writer }) => {
        const iconClass = modelElement.getAttribute('iconClass');
        if (!iconClass) return writer.createContainerElement('span'); // sécurité
        const wrapper = writer.createContainerElement('span', { class: 'fa-icon-wrapper' });
        const icon = writer.createEmptyElement('i', { class: iconClass, 'aria-hidden': 'true' });
        writer.insert(writer.createPositionAt(wrapper, 0), icon);
        return wrapper;
      }
    });

    // Commande
    class InsertFontAwesomeCommand extends Command {
      execute({ iconClass }) {
        // Normalisation : si on reçoit "fa-user" on préfixe en solid.
        let klass = iconClass || '';
        if (klass && !/(^|\s)fa-(solid|regular|brands)(\s|$)/.test(klass)) {
          klass = `fa-light ${klass}`;
        }
        if (!klass.includes('fa-')) {
          klass = 'fa-light fa-user';
        }

        const model = this.editor.model;
        model.change(writer => {
          const el = writer.createElement('fontAwesomeIcon', { iconClass: klass.trim() });
          model.insertContent(el);
        });
      }

      refresh() {
        const model = this.editor.model;
        const selection = model.document.selection;
        this.isEnabled = model.schema.checkChild(selection.getFirstPosition().parent, 'fontAwesomeIcon');
      }
    }

    editor.commands.add('insertFontAwesome', new InsertFontAwesomeCommand(editor));
  }
}

// Export
export default class FontAwesomeInsert extends Plugin {
  static get requires() { return [ FontAwesomeInsertUI, FontAwesomeInsertCommand ]; }
  static get pluginName() { return 'FontAwesomeInsert'; }
}

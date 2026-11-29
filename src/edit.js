import CodeMirror from 'codemirror';
import 'codemirror/lib/codemirror.css';
import 'codemirror/theme/monokai.css';
import 'codemirror/mode/markdown/markdown';
import 'codemirror/mode/css/css';
import 'codemirror/mode/htmlmixed/htmlmixed';
import 'codemirror/mode/javascript/javascript';
import 'codemirror/addon/search/search';
import 'codemirror/addon/search/searchcursor';
import 'codemirror/addon/search/jump-to-line';
import 'codemirror/addon/dialog/dialog';
import 'codemirror/addon/dialog/dialog.css';
import 'codemirror/addon/mode/overlay';
import 'codemirror/addon/mode/simple';

import '@yaireo/tagify/dist/tagify.css';

import 'leaflet/dist/leaflet.css';
import icon from 'leaflet/dist/images/marker-icon.png';
import icon_2x from 'leaflet/dist/images/marker-icon-2x.png';
import shadow from 'leaflet/dist/images/marker-shadow.png';
import * as L from 'leaflet';
import {
    initWorkspaceForm,
    submitHandler,
    initTagify,
    activateCloseSubmenus,
} from './fn/fn';

/** @var {Window | null} */
let preview = null;

/* ________________ TAGIFY  ________________ */

/** @var {HTMLInputElement} */
let inputTag = document.querySelector('input[name=tag]');

initTagify(inputTag);

/* ________________ LEAFLET ________________ */

L.Icon.Default.prototype.options.iconUrl = icon;
L.Icon.Default.prototype.options.iconRetinaUrl = icon_2x;
L.Icon.Default.prototype.options.shadowUrl = shadow;

/** @var {HTMLInputElement} */
let inputLatitude = document.querySelector('input[name=latitude]');

/** @var {HTMLInputElement} */
let inputLongitude = document.querySelector('input[name=longitude]');

/** @var {HTMLDetailsElement} */
let details = document.getElementById('geomap-details');

if (isNaN(inputLatitude.valueAsNumber) || isNaN(inputLongitude.valueAsNumber)) {
    var lat = 0;
    var long = 0;
    var zoom = 0;
} else {
    var lat = inputLatitude.valueAsNumber;
    var long = inputLongitude.valueAsNumber;
    var zoom = 7;
}

let map = L.map('geomap').setView([lat, long], zoom);

L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution:
        '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
}).addTo(map);

let marker = L.marker([lat, long], {
    draggable: true,
}).addTo(map);

inputLatitude.addEventListener('change', inputLatitudeChangeHandler);
inputLongitude.addEventListener('change', inputLongitudeChangeHandler);
marker.addEventListener('dragend', markerDragHandler);
details.addEventListener('toggle', () => map.invalidateSize());

/**
 * Manage a change in the latitude input
 * @param {InputEvent} e
 */
function inputLatitudeChangeHandler(e) {
    if (isNaN(e.target.valueAsNumber)) {
        return;
    }
    let coord = marker.getLatLng();
    coord.lat = e.target.valueAsNumber;
    marker.setLatLng(coord);
}

/**
 * Manage a change in the longitude input
 * @param {InputEvent} e
 */
function inputLongitudeChangeHandler(e) {
    if (isNaN(e.target.valueAsNumber)) {
        return;
    }
    let coord = marker.getLatLng();
    coord.lng = e.target.valueAsNumber;
    marker.setLatLng(coord);
}

/**
 * Manage a drag of the marker
 * @param {L.DragEndEvent} e
 */
function markerDragHandler(e) {
    inputLatitude.value = e.target.getLatLng().lat.toFixed(5);
    inputLongitude.value = e.target.getLatLng().lng.toFixed(5);
    changed();
}

/* ________________ LIGH DARK THEME ____________ */

function getAutoTheme() {
    if (window.matchMedia) {
        if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
            return 'monokai';
        } else {
            return 'default';
        }
    }
    return 'default';
}

function updateAutoTheme() {
    if (theme === 'auto') {
        for (const editor of editors) {
            editor.setOption('theme', getAutoTheme());
        }
    }
}

if (window.matchMedia) {
    var colorSchemeQuery = window.matchMedia('(prefers-color-scheme: dark)');
    colorSchemeQuery.addEventListener('change', updateAutoTheme);
}


/* ________________ CODE MIRROR ________________ */

CodeMirror.defineSimpleMode('wcms', {
    // detect a Wcms markup then pass to 'wcms' mode
    start: [
        {
            regex: /%(?=(HEADER|NAV|ASIDE|MAIN|FOOTER|CONTENT|SUMMARY|LIST|COMMENTS|COMMENT|MAP|RANDOM|MEDIA|TITLE|DESCRIPTION|DATE|TIME|DATEMODIF|TIMEMODIF|THUMBNAIL|LOCATION|RSS|AUTHORS|ID|PATH|URL|VISITCOUNT|EDITCOUNT|DISPLAYCOUNT|COMMENTCOUNT)(\?[^\s]*)?%)/,
            token: 'wcms',
            next: 'wcms',
        },
        {
            regex: /\[\[[a-z0-9\-\_\#\/]+\]\]/,
            token: 'wikilink',
            next: 'start',
        },
        { regex: /<!--/, token: 'htmlcomment', next: 'htmlcomment' },
    ],
    // 'wcms' mode, for each macro, if there is parameters, pass to its associated mode
    wcms: [
        {
            regex: /(HEADER|NAV|ASIDE|MAIN|FOOTER|CONTENT)\?/,
            token: 'wcms',
            next: 'element',
        },
        { regex: /SUMMARY\?/, token: 'wcms', next: 'summary' },
        { regex: /LIST\?/, token: 'wcms', next: 'list' },
        { regex: /COMMENTS\?/, token: 'wcms', next: 'comments' },
        { regex: /COMMENT\?/, token: 'wcms', next: 'comment' },
        { regex: /MAP\?/, token: 'wcms', next: 'map' },
        { regex: /LOCATION\?/, token: 'wcms', next: 'location' },
        { regex: /RANDOM\?/, token: 'wcms', next: 'random' },
        { regex: /MEDIA\?/, token: 'wcms', next: 'media' },
        { regex: /TITLE\?/, token: 'wcms', next: 'title' },
        { regex: /RSS\?/, token: 'wcms', next: 'rss' },
        {
            regex: /(DATE|TIME|DATEMODIF|TIMEMODIF)\?/,
            token: 'wcms',
            next: 'datetime',
        },
        { regex: /[^&]*&/, token: 'wcms', pop: true },
        { regex: /.*%/, token: 'wcms', next: 'start' },
    ],
    // 'element' mode, parameters' keywords of 'element' macros
    element: [
        {
            regex: /id|everylink|markdown|headerid|headeranchor|urllinker|tag/,
            token: 'wkeyword',
            push: 'wcms',
        },
        { regex: null, push: 'wcms' },
    ],
    // 'summary' mode, parameters' keywords of the 'summary' macro
    summary: [
        { regex: /min|max|element/, token: 'wkeyword', push: 'wcms' },
        { regex: null, push: 'wcms' },
    ],
    // 'list' mode, parameters' keywords of the 'list' macro
    list: [
        {
            regex: /sortby|order|secure|tagcompare|authorcompare|tagfilter|authorfilter|linkto|geo|invert|limit|description|thumbnail|date|time|since|until|author|hidecurrent|style|bookmark|invert/,
            token: 'wkeyword',
            push: 'wcms',
        },
        { regex: null, push: 'wcms' },
    ],
    // 'comments' mode, parameters' keywords of the 'comments' macro
    comments: [
        {
            regex: /id|order|limit|unapproved/,
            token: 'wkeyword',
            push: 'wcms',
        },
        { regex: null, push: 'wcms' },
    ],
    // 'comment' mode, parameters' keywords of the 'comment' macro
    comment: [
        {
            regex: /mode|limit/,
            token: 'wkeyword',
            push: 'wcms',
        },
        { regex: null, push: 'wcms' },
    ],
    // 'random' mode, parameters' keywords of the 'random' macro
    random: [
        {
            regex: /sortby|order|secure|tagcompare|authorcompare|tagfilter|authorfilter|linkto|geo|invert|limit|since|until|bookmark/,
            token: 'wkeyword',
            push: 'wcms',
        },
        { regex: null, push: 'wcms' },
    ],
    // 'map' mode, parameters' keywords of the 'map' macro
    map: [
        {
            regex: /sortby|order|secure|tagcompare|authorcompare|tagfilter|authorfilter|linkto|geo|invert|limit|since|until|bookmark|zoom/,
            token: 'wkeyword',
            push: 'wcms',
        },
        { regex: null, push: 'wcms' },
    ],
    // 'location' mode, parameters' keywords of the 'location' macro
    location: [
        {
            regex: /zoom/,
            token: 'wkeyword',
            push: 'wcms',
        },
        { regex: null, push: 'wcms' },
    ],
    // 'media' mode, parameters' keywords of the 'media' macro
    media: [
        { regex: /path|sortby|order|type/, token: 'wkeyword', push: 'wcms' },
        { regex: null, push: 'wcms' },
    ],
    // 'media' mode, parameters' keywords of the 'media' macro
    title: [
        { regex: /id/, token: 'wkeyword', push: 'wcms' },
        { regex: null, push: 'wcms' },
    ],
    // 'rss' mode, parameters' keywords of the 'rss' macro
    rss: [
        { regex: /bookmark/, token: 'wkeyword', push: 'wcms' },
        { regex: null, push: 'wcms' },
    ],
    // 'datetime' mode, parameters' keywords of the 'datetime' macro
    datetime: [
        { regex: /format|lang/, token: 'wkeyword', push: 'wcms' },
        { regex: null, push: 'wcms' },
    ],
    htmlcomment: [
        { regex: /.*?-->/, token: 'htmlcomment', next: 'start' },
        { regex: /.*/, token: 'htmlcomment' },
    ],
});

CodeMirror.defineMode('wcms-markdown', (config, parserConfig) => {
    return CodeMirror.overlayMode(
        CodeMirror.getMode(config, parserConfig.backdrop || 'markdown'),
        CodeMirror.getMode(config, 'wcms')
    );
});

CodeMirror.defineMode('wcms-html', (config, parserConfig) => {
    return CodeMirror.overlayMode(
        CodeMirror.getMode(config, parserConfig.backdrop || 'htmlmixed'),
        CodeMirror.getMode(config, 'wcms')
    );
});

/** @type {HTMLFormElement} */
let form;

/** @type {CodeMirror.EditorFromTextArea[]} */
let editors = [];

/** @type {boolean} */
let unsavedChanges = false;

/** @type {InputEvent} */
const inputEvent = new Event('input');

window.addEventListener('load', () => {
    initForm();
    initWorkspaceForm();
    if (theme !== 'none') {
        initEditors(theme === 'auto' ? getAutoTheme() : theme);
    }
    initEditFeatures();
    activateCloseSubmenus();
});

function initForm() {
    form = document.getElementById('update');
    let inputs = form.elements;
    for (const input of inputs) {
        input.addEventListener('input', changeHandler);
        input.addEventListener('change', changeHandler);
    }

    form.addEventListener('submit', function(event) {
        event.preventDefault();
        submitHandler(this, onSuccess);
    });
}

function initEditors(theme) {
    // disable CodeMirror's default ctrl+D shortcut (delete line)
    delete CodeMirror.keyMap['default']['Ctrl-D'];

    switch (pageversion) {
        case 1:
            editors = [
                CodeMirror.fromTextArea(document.getElementById('editmain'), {
                    mode: 'wcms-markdown',
                    lineNumbers: true,
                    lineWrapping: true,
                    styleSelectedText: true,
                    theme,
                    extraKeys: { 'Alt-F': 'findPersistent' },
                    inputStyle: 'contenteditable',
                    spellcheck: true,
                }),
                CodeMirror.fromTextArea(document.getElementById('editcss'), {
                    mode: 'css',
                    lineNumbers: true,
                    theme,
                    extraKeys: { 'Alt-F': 'findPersistent' },
                }),
                CodeMirror.fromTextArea(document.getElementById('editheader'), {
                    mode: 'wcms-markdown',
                    lineNumbers: true,
                    lineWrapping: true,
                    styleSelectedText: true,
                    theme,
                    extraKeys: { 'Alt-F': 'findPersistent' },
                    inputStyle: 'contenteditable',
                    spellcheck: true,
                }),
                CodeMirror.fromTextArea(document.getElementById('editnav'), {
                    mode: 'wcms-markdown',
                    lineNumbers: true,
                    lineWrapping: true,
                    styleSelectedText: true,
                    theme,
                    extraKeys: { 'Alt-F': 'findPersistent' },
                    inputStyle: 'contenteditable',
                    spellcheck: true,
                }),
                CodeMirror.fromTextArea(document.getElementById('editaside'), {
                    mode: 'wcms-markdown',
                    lineNumbers: true,
                    lineWrapping: true,
                    styleSelectedText: true,
                    theme,
                    extraKeys: { 'Alt-F': 'findPersistent' },
                    inputStyle: 'contenteditable',
                    spellcheck: true,
                }),
                CodeMirror.fromTextArea(document.getElementById('editfooter'), {
                    mode: 'wcms-markdown',
                    lineNumbers: true,
                    lineWrapping: true,
                    styleSelectedText: true,
                    theme,
                    extraKeys: { 'Alt-F': 'findPersistent' },
                    inputStyle: 'contenteditable',
                    spellcheck: true,
                }),
                CodeMirror.fromTextArea(document.getElementById('editbody'), {
                    mode: 'wcms-html',
                    lineNumbers: true,
                    styleSelectedText: true,
                    theme,
                    extraKeys: { 'Alt-F': 'findPersistent' },
                }),
                CodeMirror.fromTextArea(
                    document.getElementById('editjavascript'),
                    {
                        mode: 'javascript',
                        lineNumbers: true,
                        theme,
                        extraKeys: { 'Alt-F': 'findPersistent' },
                    }
                ),
            ];
            break;

        case 2:
            editors = [
                CodeMirror.fromTextArea(
                    document.getElementById('editcontent'),
                    {
                        mode: 'wcms-markdown',
                        lineNumbers: true,
                        lineWrapping: true,
                        styleSelectedText: true,
                        theme,
                        extraKeys: { 'Alt-F': 'findPersistent' },
                        inputStyle: 'contenteditable',
                        spellcheck: true,
                    }
                ),
                CodeMirror.fromTextArea(document.getElementById('editcss'), {
                    mode: 'css',
                    lineNumbers: true,
                    theme,
                    extraKeys: { 'Alt-F': 'findPersistent' },
                }),
                CodeMirror.fromTextArea(document.getElementById('editbody'), {
                    mode: 'wcms-html',
                    lineNumbers: true,
                    styleSelectedText: true,
                    theme,
                    extraKeys: { 'Alt-F': 'findPersistent' },
                }),
                CodeMirror.fromTextArea(
                    document.getElementById('editjavascript'),
                    {
                        mode: 'javascript',
                        lineNumbers: true,
                        theme,
                        extraKeys: { 'Alt-F': 'findPersistent' },
                    }
                ),
            ];
            break;
    }

    for (const editor of editors) {
        editor.on('change', cmChangeHandler);
    }
}

function initEditFeatures() {
    const fontSizeInput = document.getElementById('editfontsize');
    fontSizeInput.addEventListener('change', fontSizeChangeHandler);
    fontSizeInput.dispatchEvent(new Event('change'));

    const themeSelect = document.getElementById('edithighlighttheme');
    themeSelect.addEventListener('change', themeChangeHandler);

    const markdownHeaderToggle = document.getElementById('markdownheading');
    markdownHeaderToggle.addEventListener(
        'change',
        markdownHeadingChangeHandler
    );

    document.getElementById('title').addEventListener('input', e => {
        pagetitle = e.target.value;
    });

    window.onkeydown = keyboardHandler;
    window.onbeforeunload = confirmExit;
}

/**
 * Manage a keyboardEvent
 * @param {KeyboardEvent} e
 */
function keyboardHandler(e) {
    if (e.composed) {
        if (e.ctrlKey || e.metaKey) {
            switch (e.key) {
                // ctrl + s
                case 's':
                    form.requestSubmit();
                    break;
                // ctrl + d
                case 'd':
                    const a = document.getElementById('display');
                    const href = a.getAttribute('href');
                    const target = a.getAttribute('target');
                    try {
                        preview.location.reload();
                    } catch {
                        preview = window.open(href, target);
                    }
                    break;
                default:
                    return true;
            }
            e.preventDefault();
            return false;
        }
    }
}

/**
 * Manage change event
 * @param {InputEvent} e
 */
function changeHandler(e) {
    if (
        e.target.classList.contains('toggle') ||
        e.target.classList.contains('checkboxtab')
    ) {
        return;
    }
    changed();
}

/**
 * Manage CodeMirror editor change event
 * @param {CodeMirror.EditorFromTextArea} cm the CodeMirror instance
 */
function cmChangeHandler(cm) {
    let textArea = cm.getTextArea();
    textArea.value = cm.getValue();
    textArea.dispatchEvent(inputEvent);
}

function fontSizeChangeHandler(e) {
    const editorElements = document.getElementsByClassName('editorarea');
    for (const element of editorElements) {
        element.style.fontSize = `${e.target.value}px`;
    }
    for (const editor of editors) {
        const element = editor.getWrapperElement();
        element.style.fontSize = `${e.target.value}px`;
        editor.refresh();
    }
}

/**
 *
 * @param {InputEvent} e
 */
function themeChangeHandler(e) {
    let newTheme = e.target.value === 'auto' ? getAutoTheme() : e.target.value;

    if (theme === 'none') {
        initEditors(newTheme);
    } else {
        for (const editor of editors) {
            if (newTheme === 'none') {
                editor.toTextArea();
            } else {
                editor.setOption('theme', newTheme);
            }
        }
    }
    theme = e.target.value;
}

function markdownHeadingChangeHandler(e) {
    const tabs = document.querySelector('.tabs');
    tabs.setAttribute('data-markdownheading', +e.target.checked);
}

/**
 * Manage a beforeUnloadEvent
 * @param {BeforeUnloadEvent} e
 */
function confirmExit(e) {
    if (unsavedChanges) {
        return 'You have unsaved changes, do you really want to leave this page?';
    }
}

function changed() {
    unsavedChanges = true;
    document.title = '✏ *' + pagetitle;
    document.getElementById('editstatus').innerHTML = '*';
}

function saved(data) {
    unsavedChanges = false;
    document.title = '✏ ' + pagetitle;
    document.getElementById('editstatus').innerHTML = '';
    document.querySelector('input[name="datemodif"]').value = data.datemodif;
}

function onSuccess(response) {
    saved(JSON.parse(response));
}

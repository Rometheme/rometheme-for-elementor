/* global figma, __html__ */

/**
 * RTMKit Figma UI Kit & Bridge — Demo Plugin (Zero-Build Sandbox)
 *
 * Demonstrates:
 * 1. Generating RTMKit UI Kit components directly on the Figma canvas with
 *    standardized slot naming + hidden pluginData ("rtmkit_widget").
 * 2. Tagging any existing Figma frame as an RTMKit widget.
 * 3. Deterministically translating selected Figma frames into:
 *    - Elementor Global Kit JSON (colors & typography)
 *    - Header / Footer detection
 *    - Valid Elementor Flexbox Container + RTMKit Widget Section Tree JSON
 */

figma.showUI(__html__, { width: 420, height: 640, themeColors: true });

/* ------------------------------------------------------------------ helpers */

function hexToRgb(hex) {
  const clean = hex.replace('#', '');
  const n = parseInt(clean, 16);
  return {
    r: ((n >> 16) & 255) / 255,
    g: ((n >> 8) & 255) / 255,
    b: (n & 255) / 255,
  };
}

function rgbToHex(color) {
  if (!color || typeof color.r !== 'number') return null;
  const toHex = (v) =>
    Math.max(0, Math.min(255, Math.round(v * 255)))
      .toString(16)
      .padStart(2, '0');
  return ('#' + toHex(color.r) + toHex(color.g) + toHex(color.b)).toUpperCase();
}

function getSolidFillHex(node) {
  if (!node || !Array.isArray(node.fills)) return null;
  for (const f of node.fills) {
    if (f && f.visible !== false && f.type === 'SOLID' && f.color) {
      return rgbToHex(f.color);
    }
  }
  return null;
}

function solidFill(hex) {
  return [{ type: 'SOLID', color: hexToRgb(hex) }];
}

function randomElId() {
  return Math.random().toString(36).slice(2, 9);
}

async function ensureDemoFonts() {
  const fonts = [
    { family: 'Inter', style: 'Regular' },
    { family: 'Inter', style: 'Medium' },
    { family: 'Inter', style: 'Semi Bold' },
    { family: 'Inter', style: 'Bold' },
  ];
  for (const f of fonts) {
    try {
      await figma.loadFontAsync(f);
    } catch (_e) {
      // Fallback gracefully if a style is unavailable.
    }
  }
}

function makeText(chars, size, style, hex, name) {
  const t = figma.createText();
  t.name = name || chars.slice(0, 24);
  t.fontName = { family: 'Inter', style: style || 'Regular' };
  t.fontSize = size;
  t.characters = chars;
  t.fills = solidFill(hex);
  return t;
}

function makeAutoFrame(name, direction, opts) {
  const f = figma.createFrame();
  f.name = name;
  f.layoutMode = direction; // 'HORIZONTAL' | 'VERTICAL'
  f.primaryAxisSizingMode = (opts && opts.primarySizing) || 'AUTO';
  f.counterAxisSizingMode = (opts && opts.counterSizing) || 'AUTO';
  f.itemSpacing = (opts && opts.gap) !== undefined ? opts.gap : 16;
  f.paddingTop = (opts && opts.pt) !== undefined ? opts.pt : 0;
  f.paddingRight = (opts && opts.pr) !== undefined ? opts.pr : 0;
  f.paddingBottom = (opts && opts.pb) !== undefined ? opts.pb : 0;
  f.paddingLeft = (opts && opts.pl) !== undefined ? opts.pl : 0;
  if (opts && opts.bg) {
    f.fills = solidFill(opts.bg);
  } else {
    f.fills = [];
  }
  if (opts && opts.radius) f.cornerRadius = opts.radius;
  if (opts && opts.stroke) {
    f.strokes = solidFill(opts.stroke);
    f.strokeWeight = 1;
  }
  if (opts && opts.primaryAlign) f.primaryAxisAlignItems = opts.primaryAlign;
  if (opts && opts.counterAlign) f.counterAxisAlignItems = opts.counterAlign;
  return f;
}

function markWidget(node, slug) {
  node.setPluginData('rtmkit_widget', slug);
  return node;
}

/* --------------------------------------------------- UI Kit Demo Generators */

async function createHeaderNavbar() {
  const bar = makeAutoFrame('[rtm:header] Site Header Navbar', 'HORIZONTAL', {
    bg: '#F7F5EF',
    pt: 20,
    pb: 20,
    pl: 48,
    pr: 48,
    gap: 32,
    primaryAlign: 'SPACE_BETWEEN',
    counterAlign: 'CENTER',
    primarySizing: 'FIXED',
    counterSizing: 'AUTO',
  });
  bar.resize(1280, 84);
  bar.setPluginData('rtmkit_template_role', 'header');

  const logo = makeAutoFrame('[rtm:site-logo] Brand Logo', 'HORIZONTAL', { gap: 8, counterAlign: 'CENTER' });
  markWidget(logo, 'site-logo');
  const dot = figma.createEllipse();
  dot.resize(24, 24);
  dot.fills = solidFill('#0F2033');
  dot.name = 'slot:logo_mark';
  logo.appendChild(dot);
  logo.appendChild(makeText('NAVORA', 20, 'Bold', '#0F2033', 'slot:logo_text'));

  const nav = makeAutoFrame('[rtm:rtm-navmenu] Primary Navigation', 'HORIZONTAL', { gap: 28, counterAlign: 'CENTER' });
  markWidget(nav, 'rtm-navmenu');
  ['Home', 'About', 'Yacht', 'Services', 'Contact'].forEach((label, i) => {
    nav.appendChild(makeText(label, 14, i === 1 ? 'Semi Bold' : 'Medium', i === 1 ? '#C7AE83' : '#0F2033', 'slot:menu_item'));
  });

  const cta = makeAutoFrame('[rtm:button] Header CTA', 'HORIZONTAL', {
    bg: '#0F2033',
    pt: 12,
    pb: 12,
    pl: 24,
    pr: 24,
    radius: 4,
    counterAlign: 'CENTER',
  });
  markWidget(cta, 'button');
  cta.appendChild(makeText('Book Now', 14, 'Semi Bold', '#FFFFFF', 'slot:button_text'));

  bar.appendChild(logo);
  bar.appendChild(nav);
  bar.appendChild(cta);
  return bar;
}

async function createAdvancedHeading() {
  const wrap = makeAutoFrame('[rtm:rkit_advanced_heading] Dual Color Heading', 'VERTICAL', { gap: 0 });
  markWidget(wrap, 'rkit_advanced_heading');

  const text = makeText('A Legacy Built\nAround The Sea', 56, 'Bold', '#0F2033', 'slot:text');
  // Apply dual color directly in Figma so the translator reads getStyledTextSegments()!
  text.setRangeFills(0, 15, solidFill('#0F2033'));
  text.setRangeFills(15, text.characters.length, solidFill('#C7AE83'));
  text.lineHeight = { value: 112, unit: 'PERCENT' };

  wrap.appendChild(text);
  return wrap;
}

async function createImageBox(title, desc, btnLabel) {
  const card = makeAutoFrame('[rtm:rkit_image_box] Service Card', 'VERTICAL', {
    bg: '#FFFFFF',
    pt: 20,
    pb: 24,
    pl: 20,
    pr: 20,
    gap: 14,
    radius: 16,
    stroke: '#E5E0D6',
    primarySizing: 'AUTO',
    counterSizing: 'FIXED',
  });
  card.resize(360, 420);
  markWidget(card, 'rkit_image_box');

  const imgBox = figma.createRectangle();
  imgBox.name = 'slot:image';
  imgBox.resize(320, 200);
  imgBox.cornerRadius = 10;
  imgBox.fills = solidFill('#D8D1C5');
  card.appendChild(imgBox);

  const t = makeText(title || 'Private Yacht Charter', 20, 'Bold', '#0F2033', 'slot:title');
  const d = makeText(
    desc || 'Tailored Mediterranean voyages with dedicated crew and five-star dining.',
    14,
    'Regular',
    '#5A6472',
    'slot:description'
  );
  d.resize(320, 44);
  d.textAutoResize = 'HEIGHT';

  const btn = makeAutoFrame('slot:button', 'HORIZONTAL', {
    bg: '#0F2033',
    pt: 10,
    pb: 10,
    pl: 18,
    pr: 18,
    radius: 6,
  });
  btn.appendChild(makeText(btnLabel || 'Explore Charter', 13, 'Semi Bold', '#FFFFFF', 'slot:button_text'));

  card.appendChild(t);
  card.appendChild(d);
  card.appendChild(btn);
  return card;
}

async function createCounter(num, suffix, label) {
  const box = makeAutoFrame('[rtm:rkit-counter] KPI Counter', 'VERTICAL', {
    bg: '#FFFFFF',
    pt: 24,
    pb: 24,
    pl: 28,
    pr: 28,
    gap: 6,
    radius: 12,
    stroke: '#E5E0D6',
    counterAlign: 'CENTER',
  });
  markWidget(box, 'rkit-counter');

  const row = makeAutoFrame('slot:value_row', 'HORIZONTAL', { gap: 2, counterAlign: 'CENTER' });
  row.appendChild(makeText(String(num || '25'), 40, 'Bold', '#0F2033', 'slot:number'));
  row.appendChild(makeText(suffix || '+', 32, 'Bold', '#C7AE83', 'slot:suffix'));

  box.appendChild(row);
  box.appendChild(makeText(label || 'Years at Sea', 14, 'Medium', '#5A6472', 'slot:title'));
  return box;
}

async function createAccordion() {
  const acc = makeAutoFrame('[rtm:rkit-accordion] FAQ Accordion', 'VERTICAL', {
    gap: 12,
    primarySizing: 'AUTO',
    counterSizing: 'FIXED',
  });
  acc.resize(760, 260);
  markWidget(acc, 'rkit-accordion');

  const items = [
    {
      q: 'What is included in a private yacht charter?',
      a: 'Every charter includes captain, crew, curated itinerary planning, and onboard concierge service.',
      open: true,
    },
    {
      q: 'How far in advance should we book?',
      a: 'We recommend booking 2 to 4 months ahead for peak summer Mediterranean routes.',
      open: false,
    },
    {
      q: 'Can itineraries be customized during the trip?',
      a: 'Yes, your captain can adjust anchorages and ports daily according to weather and preference.',
      open: false,
    },
  ];

  items.forEach((it, idx) => {
    const itemFrame = makeAutoFrame('slot:item', 'VERTICAL', {
      bg: '#FFFFFF',
      pt: 18,
      pb: 18,
      pl: 22,
      pr: 22,
      gap: 8,
      radius: 10,
      stroke: '#E5E0D6',
      primarySizing: 'AUTO',
      counterSizing: 'FIXED',
    });
    itemFrame.resize(760, it.open ? 94 : 58);
    itemFrame.setPluginData('rtmkit_open_default', it.open ? 'yes' : '');

    const qText = makeText(it.q, 16, 'Semi Bold', '#0F2033', 'slot:item_title');
    itemFrame.appendChild(qText);

    const aText = makeText(it.a, 14, 'Regular', '#5A6472', 'slot:item_content');
    aText.resize(716, 40);
    aText.textAutoResize = 'HEIGHT';
    itemFrame.appendChild(aText);
    acc.appendChild(itemFrame);
  });

  return acc;
}

async function createCtaBanner() {
  const cta = makeAutoFrame('[rtm:rkit-cta] CTA Banner', 'VERTICAL', {
    bg: '#0F2033',
    pt: 48,
    pb: 48,
    pl: 56,
    pr: 56,
    gap: 16,
    radius: 20,
    counterAlign: 'CENTER',
    primarySizing: 'AUTO',
    counterSizing: 'FIXED',
  });
  cta.resize(1120, 240);
  markWidget(cta, 'rkit-cta');

  cta.appendChild(makeText('Ready to Sail Beyond the Horizon?', 34, 'Bold', '#FFFFFF', 'slot:title'));
  cta.appendChild(
    makeText(
      'Speak with our charter specialists to design your custom yacht journey.',
      15,
      'Regular',
      '#D6DCE4',
      'slot:description'
    )
  );

  const btn = makeAutoFrame('slot:button', 'HORIZONTAL', {
    bg: '#C7AE83',
    pt: 14,
    pb: 14,
    pl: 28,
    pr: 28,
    radius: 6,
  });
  btn.appendChild(makeText('Request Private Quote', 14, 'Semi Bold', '#0F2033', 'slot:button_text'));
  cta.appendChild(btn);

  return cta;
}

async function insertSingleWidget(kind) {
  await ensureDemoFonts();
  let node = null;
  if (kind === 'header') node = await createHeaderNavbar();
  else if (kind === 'rkit_advanced_heading') node = await createAdvancedHeading();
  else if (kind === 'rkit_image_box') node = await createImageBox();
  else if (kind === 'rkit-counter') node = await createCounter('25', '+', 'Years at Sea');
  else if (kind === 'rkit-accordion') node = await createAccordion();
  else if (kind === 'rkit-cta') node = await createCtaBanner();

  if (!node) return;
  const center = figma.viewport.center;
  node.x = Math.round(center.x - node.width / 2);
  node.y = Math.round(center.y - node.height / 2);
  figma.currentPage.appendChild(node);
  figma.currentPage.selection = [node];
  figma.viewport.scrollAndZoomIntoView([node]);
  figma.ui.postMessage({ type: 'status', message: 'Inserted ' + node.name + ' onto canvas.' });
}

async function insertFullDemoPage() {
  await ensureDemoFonts();
  const page = makeAutoFrame('RTMKit Demo Landing Page', 'VERTICAL', {
    bg: '#F7F5EF',
    gap: 64,
    pt: 0,
    pb: 80,
    pl: 0,
    pr: 0,
    counterAlign: 'CENTER',
    primarySizing: 'AUTO',
    counterSizing: 'FIXED',
  });
  page.resize(1280, 1600);

  // 1. Header
  page.appendChild(await createHeaderNavbar());

  // 2. Hero Section
  const hero = makeAutoFrame('Hero Section', 'VERTICAL', {
    gap: 24,
    pl: 80,
    pr: 80,
    primarySizing: 'AUTO',
    counterSizing: 'FIXED',
  });
  hero.resize(1280, 220);
  hero.appendChild(await createAdvancedHeading());
  hero.appendChild(
    makeText(
      'Discover a world of exceptional yacht experiences, personalized service, and unforgettable journeys.',
      16,
      'Regular',
      '#5A6472',
      'Hero Subtext'
    )
  );
  page.appendChild(hero);

  // 3. KPI Row (3x rkit-counter)
  const kpiRow = makeAutoFrame('KPI Stats Section', 'HORIZONTAL', { gap: 24, primaryAlign: 'CENTER' });
  kpiRow.appendChild(await createCounter('25', '+', 'Years at Sea'));
  kpiRow.appendChild(await createCounter('140', '+', 'Luxury Vessels'));
  kpiRow.appendChild(await createCounter('99', '%', 'Client Satisfaction'));
  page.appendChild(kpiRow);

  // 4. Services Row (2x rkit_image_box)
  const cardsRow = makeAutoFrame('Services Section', 'HORIZONTAL', { gap: 24, primaryAlign: 'CENTER' });
  cardsRow.appendChild(await createImageBox('Private Yacht Charter', 'Custom Mediterranean itineraries with five-star onboard crew.', 'Explore Charter'));
  cardsRow.appendChild(await createImageBox('Yacht Management', 'Full technical, crewing, and financial management for owners.', 'Learn More'));
  page.appendChild(cardsRow);

  // 5. FAQ Section (rkit-accordion)
  const faqWrap = makeAutoFrame('FAQ Section', 'VERTICAL', { gap: 20, counterAlign: 'CENTER' });
  faqWrap.appendChild(makeText('Frequently Asked Questions', 32, 'Bold', '#0F2033', 'FAQ Heading'));
  faqWrap.appendChild(await createAccordion());
  page.appendChild(faqWrap);

  // 6. CTA Section (rkit-cta)
  page.appendChild(await createCtaBanner());

  const center = figma.viewport.center;
  page.x = Math.round(center.x - 640);
  page.y = Math.round(center.y - 400);
  figma.currentPage.appendChild(page);
  figma.currentPage.selection = [page];
  figma.viewport.scrollAndZoomIntoView([page]);
  figma.ui.postMessage({
    type: 'status',
    message: 'Generated full RTMKit UI Kit Demo Page! Switch to "Scan & Translate" to inspect the 1:1 Elementor JSON.',
  });
}

/* ------------------------------------------- Deterministic 1:1 Translator */

function findSlot(node, slotName) {
  if (!node || !('children' in node)) return null;
  for (const child of node.children) {
    if (child.name === slotName) return child;
    const nested = findSlot(child, slotName);
    if (nested) return nested;
  }
  return null;
}

function findAllSlots(node, slotName) {
  const found = [];
  if (!node || !('children' in node)) return found;
  for (const child of node.children) {
    if (child.name === slotName) found.push(child);
    else if ('children' in child) found.push(...findAllSlots(child, slotName));
  }
  return found;
}

function detectWidgetSlug(node) {
  const tagged = node.getPluginData ? node.getPluginData('rtmkit_widget') : '';
  if (tagged) return tagged;
  const m = /^\[rtm:([a-z0-9_-]+)\]/i.exec(node.name || '');
  return m ? m[1] : null;
}

function readTypography(textNode, prefix) {
  if (!textNode || textNode.type !== 'TEXT') return {};
  const out = {};
  out[prefix + '_typography'] = 'custom';
  if (textNode.fontName && typeof textNode.fontName === 'object' && textNode.fontName.family) {
    out[prefix + '_font_family'] = textNode.fontName.family;
    const style = (textNode.fontName.style || '').toLowerCase();
    if (style.includes('bold') && !style.includes('semi')) out[prefix + '_font_weight'] = '700';
    else if (style.includes('semi')) out[prefix + '_font_weight'] = '600';
    else if (style.includes('medium')) out[prefix + '_font_weight'] = '500';
    else out[prefix + '_font_weight'] = '400';
  }
  if (typeof textNode.fontSize === 'number') {
    out[prefix + '_font_size'] = { size: textNode.fontSize, unit: 'px', sizes: [] };
  }
  return out;
}

function translateAdvancedHeading(node) {
  const textNode = findSlot(node, 'slot:text') || (node.type === 'TEXT' ? node : null);
  let mainColor = '#0F2033';
  let highlightColor = '#C7AE83';
  let formattedText = textNode ? textNode.characters : 'Heading';

  if (textNode && typeof textNode.getStyledTextSegments === 'function') {
    const segs = textNode.getStyledTextSegments(['fills']);
    if (segs.length >= 2) {
      const firstHex = segs[0].fills && segs[0].fills[0] ? rgbToHex(segs[0].fills[0].color) : mainColor;
      const secondHex = segs[1].fills && segs[1].fills[0] ? rgbToHex(segs[1].fills[0].color) : highlightColor;
      if (firstHex) mainColor = firstHex;
      if (secondHex) highlightColor = secondHex;
      formattedText = segs
        .map((s, idx) => (idx === 0 ? s.characters : '{{' + s.characters + '}}'))
        .join('');
    } else if (segs.length === 1 && segs[0].fills && segs[0].fills[0]) {
      mainColor = rgbToHex(segs[0].fills[0].color) || mainColor;
    }
  }

  return {
    id: randomElId(),
    elType: 'widget',
    widgetType: 'rkit_advanced_heading',
    settings: Object.assign(
      {
        text: formattedText,
        html_tag: 'h1',
        alignment: 'left',
        wrap_headingtext_background_background: 'classic',
        wrap_headingtext_background_color: mainColor,
        headline_background_background: 'classic',
        headline_background_color: highlightColor,
      },
      readTypography(textNode, 'wrap_head_typography'),
      readTypography(textNode, 'head_typography')
    ),
    elements: [],
  };
}

function translateImageBox(node) {
  const titleNode = findSlot(node, 'slot:title');
  const descNode = findSlot(node, 'slot:description');
  const btnNode = findSlot(node, 'slot:button');
  const btnTextNode = findSlot(node, 'slot:button_text');

  return {
    id: randomElId(),
    elType: 'widget',
    widgetType: 'rkit_image_box',
    settings: Object.assign(
      {
        imagebox_title: titleNode ? titleNode.characters : 'Card Title',
        imagebox_description: descNode ? descNode.characters : '',
        imagebox_show_button_readmore: btnNode ? 'yes' : '',
        imagebox_readmore_text: btnTextNode ? btnTextNode.characters : 'Read More',
        title_color: getSolidFillHex(titleNode) || '#0F2033',
        desc_color: getSolidFillHex(descNode) || '#5A6472',
        btn_text_color_normal: getSolidFillHex(btnTextNode) || '#FFFFFF',
        con_radius: {
          top: String(node.cornerRadius || 0),
          right: String(node.cornerRadius || 0),
          bottom: String(node.cornerRadius || 0),
          left: String(node.cornerRadius || 0),
          unit: 'px',
          isLinked: true,
        },
      },
      readTypography(titleNode, 'title_typography'),
      readTypography(descNode, 'desc_typography')
    ),
    elements: [],
  };
}

function translateCounter(node) {
  const numNode = findSlot(node, 'slot:number');
  const sufNode = findSlot(node, 'slot:suffix');
  const titleNode = findSlot(node, 'slot:title');
  const endNum = numNode ? parseFloat(numNode.characters.replace(/[^0-9.]/g, '')) || 0 : 0;

  return {
    id: randomElId(),
    elType: 'widget',
    widgetType: 'rkit-counter',
    settings: {
      title_text: titleNode ? titleNode.characters : 'Metric',
      starting_number: 0,
      end_number: endNum,
      suffix_number: sufNode ? sufNode.characters : '',
      counter_color: getSolidFillHex(numNode) || '#0F2033',
      suffix_number_color: getSolidFillHex(sufNode) || '#C7AE83',
      counter_title_color: getSolidFillHex(titleNode) || '#5A6472',
    },
    elements: [],
  };
}

function translateAccordion(node) {
  const itemFrames = findAllSlots(node, 'slot:item');
  const listItems = itemFrames.map((item, idx) => {
    const q = findSlot(item, 'slot:item_title');
    const a = findSlot(item, 'slot:item_content');
    const open = item.getPluginData ? item.getPluginData('rtmkit_open_default') : idx === 0 ? 'yes' : '';
    return {
      _id: randomElId(),
      accordion_title: q ? q.characters : 'Question #' + (idx + 1),
      item_description: a ? a.characters : '',
      open_default: open || '',
    };
  });

  const firstTitle = itemFrames[0] ? findSlot(itemFrames[0], 'slot:item_title') : null;
  const firstContent = itemFrames[0] ? findSlot(itemFrames[0], 'slot:item_content') : null;

  return {
    id: randomElId(),
    elType: 'widget',
    widgetType: 'rkit-accordion',
    settings: {
      list_items: listItems,
      text_color_close: getSolidFillHex(firstTitle) || '#0F2033',
      text_color_open: getSolidFillHex(firstTitle) || '#0F2033',
      content_color: getSolidFillHex(firstContent) || '#5A6472',
      acc_background_close_background: 'classic',
      acc_background_close_color: getSolidFillHex(itemFrames[0]) || '#FFFFFF',
    },
    elements: [],
  };
}

function translateCta(node) {
  const titleNode = findSlot(node, 'slot:title');
  const descNode = findSlot(node, 'slot:description');
  const btnNode = findSlot(node, 'slot:button');
  const btnTextNode = findSlot(node, 'slot:button_text');

  return {
    id: randomElId(),
    elType: 'widget',
    widgetType: 'rkit-cta',
    settings: {
      content_title: titleNode ? titleNode.characters : 'Call To Action',
      content_description: descNode ? descNode.characters : '',
      is_show_btn: btnNode ? 'yes' : '',
      button_text: btnTextNode ? btnTextNode.characters : 'Get Started',
      title_color_normal: getSolidFillHex(titleNode) || '#FFFFFF',
      description_color_normal: getSolidFillHex(descNode) || '#D6DCE4',
      btn_color_normal: getSolidFillHex(btnTextNode) || '#0F2033',
      box_radius: {
        top: String(node.cornerRadius || 0),
        right: String(node.cornerRadius || 0),
        bottom: String(node.cornerRadius || 0),
        left: String(node.cornerRadius || 0),
        unit: 'px',
        isLinked: true,
      },
    },
    elements: [],
  };
}

function translateNode(node, isInner, report) {
  const slug = detectWidgetSlug(node);

  if (slug === 'rkit_advanced_heading') {
    report.widgets.push({ slug, name: node.name, mode: 'ui-kit-1:1' });
    return translateAdvancedHeading(node);
  }
  if (slug === 'rkit_image_box') {
    report.widgets.push({ slug, name: node.name, mode: 'ui-kit-1:1' });
    return translateImageBox(node);
  }
  if (slug === 'rkit-counter') {
    report.widgets.push({ slug, name: node.name, mode: 'ui-kit-1:1' });
    return translateCounter(node);
  }
  if (slug === 'rkit-accordion') {
    report.widgets.push({ slug, name: node.name, mode: 'ui-kit-1:1' });
    return translateAccordion(node);
  }
  if (slug === 'rkit-cta') {
    report.widgets.push({ slug, name: node.name, mode: 'ui-kit-1:1' });
    return translateCta(node);
  }
  if (slug === 'site-logo') {
    report.widgets.push({ slug, name: node.name, mode: 'ui-kit-1:1' });
    return { id: randomElId(), elType: 'widget', widgetType: 'site-logo', settings: {}, elements: [] };
  }
  if (slug === 'rtm-navmenu') {
    report.widgets.push({ slug, name: node.name, mode: 'ui-kit-1:1' });
    return { id: randomElId(), elType: 'widget', widgetType: 'rtm-navmenu', settings: { 'menu-select': 'main-menu' }, elements: [] };
  }
  if (slug === 'button') {
    const bt = findSlot(node, 'slot:button_text');
    report.widgets.push({ slug: 'button', name: node.name, mode: 'core-fallback' });
    return {
      id: randomElId(),
      elType: 'widget',
      widgetType: 'button',
      settings: {
        text: bt ? bt.characters : 'Button',
        background_color: getSolidFillHex(node) || '#0F2033',
        button_text_color: getSolidFillHex(bt) || '#FFFFFF',
      },
      elements: [],
    };
  }

  // Plain Text node -> Elementor heading or text-editor
  if (node.type === 'TEXT') {
    const isHeading = typeof node.fontSize === 'number' && node.fontSize >= 24;
    const wSlug = isHeading ? 'heading' : 'text-editor';
    report.widgets.push({ slug: wSlug, name: node.name, mode: 'core-fallback' });
    return {
      id: randomElId(),
      elType: 'widget',
      widgetType: wSlug,
      settings: isHeading
        ? { title: node.characters, title_color: getSolidFillHex(node) || '#0F2033' }
        : { editor: '<p>' + node.characters + '</p>', text_color: getSolidFillHex(node) || '#5A6472' },
      elements: [],
    };
  }

  // Frame / Group -> Elementor Flexbox Container
  if ('children' in node) {
    const settings = {
      _title: node.name,
      content_width: isInner ? 'full' : 'boxed',
      flex_direction: node.layoutMode === 'HORIZONTAL' ? 'row' : 'column',
    };
    const bg = getSolidFillHex(node);
    if (bg) {
      settings.background_background = 'classic';
      settings.background_color = bg;
    }
    if (typeof node.itemSpacing === 'number') {
      settings.flex_gap = {
        column: String(node.itemSpacing),
        row: String(node.itemSpacing),
        unit: 'px',
        size: node.itemSpacing,
        isLinked: true,
      };
    }
    if (
      typeof node.paddingTop === 'number' &&
      (node.paddingTop || node.paddingRight || node.paddingBottom || node.paddingLeft)
    ) {
      settings.padding = {
        top: String(node.paddingTop || 0),
        right: String(node.paddingRight || 0),
        bottom: String(node.paddingBottom || 0),
        left: String(node.paddingLeft || 0),
        unit: 'px',
        isLinked: false,
      };
    }
    const justifyMap = { MIN: 'flex-start', CENTER: 'center', MAX: 'flex-end', SPACE_BETWEEN: 'space-between' };
    if (justifyMap[node.primaryAxisAlignItems]) {
      settings.flex_justify_content = justifyMap[node.primaryAxisAlignItems];
    }
    const alignMap = { MIN: 'flex-start', CENTER: 'center', MAX: 'flex-end' };
    if (alignMap[node.counterAxisAlignItems]) {
      settings.flex_align_items = alignMap[node.counterAxisAlignItems];
    }

    const elements = [];
    for (const child of node.children) {
      if (child.visible === false) continue;
      // Separate header/footer templates at root page level.
      const role = child.getPluginData ? child.getPluginData('rtmkit_template_role') : '';
      if (!isInner && (role === 'header' || /^\[rtm:header\]/i.test(child.name))) {
        report.header = translateNode(child, false, report);
        continue;
      }
      if (!isInner && (role === 'footer' || /^\[rtm:footer\]/i.test(child.name))) {
        report.footer = translateNode(child, false, report);
        continue;
      }
      const translated = translateNode(child, true, report);
      if (translated) elements.push(translated);
    }

    return {
      id: randomElId(),
      elType: 'container',
      isInner: isInner,
      settings,
      elements,
    };
  }

  return null;
}

function collectColorsAndFonts(node, palette, fonts) {
  const hex = getSolidFillHex(node);
  if (hex) palette[hex] = (palette[hex] || 0) + 1;
  if (node.type === 'TEXT' && node.fontName && typeof node.fontName === 'object' && node.fontName.family) {
    fonts[node.fontName.family] = true;
  }
  if ('children' in node) {
    for (const c of node.children) {
      if (c.visible !== false) collectColorsAndFonts(c, palette, fonts);
    }
  }
}

function scanCurrentSelection() {
  const sel = figma.currentPage.selection;
  if (!sel || sel.length === 0) {
    figma.ui.postMessage({ type: 'error', message: 'Select a Figma frame or RTMKit component first.' });
    return;
  }

  const root = sel[0];
  const palette = {};
  const fonts = {};
  collectColorsAndFonts(root, palette, fonts);

  const sortedColors = Object.entries(palette)
    .sort((a, b) => b[1] - a[1])
    .map((e) => e[0]);

  const primaryFont = Object.keys(fonts)[0] || 'Inter';
  const globalKit = {
    title: 'Kit Styles: ' + root.name,
    system_colors: {
      primary: sortedColors[0] || '#0F2033',
      secondary: sortedColors[1] || '#5A6472',
      text: sortedColors[2] || '#333333',
      accent: sortedColors[3] || '#C7AE83',
    },
    custom_colors: sortedColors.slice(4, 10).map((c, i) => ({
      _id: 'color_' + (i + 1),
      title: 'Palette ' + (i + 1),
      color: c,
    })),
    system_typography: {
      primary: { font_family: primaryFont, font_weight: '700', font_size: 48, line_height: 1.15 },
      text: { font_family: primaryFont, font_weight: '400', font_size: 16, line_height: 1.6 },
    },
  };

  const report = { widgets: [], header: null, footer: null };
  const pageTree = translateNode(root, false, report);

  figma.ui.postMessage({
    type: 'scan-result',
    selectionName: root.name,
    globalKit,
    hasHeader: Boolean(report.header),
    hasFooter: Boolean(report.footer),
    headerTree: report.header,
    footerTree: report.footer,
    pageTree,
    widgets: report.widgets,
  });
}

function tagCurrentSelection(slug) {
  const sel = figma.currentPage.selection;
  if (!sel || sel.length === 0) {
    figma.ui.postMessage({ type: 'error', message: 'Select a frame in Figma first to tag it.' });
    return;
  }
  const node = sel[0];
  node.setPluginData('rtmkit_widget', slug);
  if (!/^\[rtm:/i.test(node.name)) {
    node.name = '[rtm:' + slug + '] ' + node.name;
  }
  figma.ui.postMessage({ type: 'status', message: 'Tagged "' + node.name + '" as RTMKit widget: ' + slug });
}

/* ---------------------------------------------------------- message router */

figma.ui.onmessage = async (msg) => {
  try {
    if (msg.type === 'insert-widget') {
      await insertSingleWidget(msg.widget);
    } else if (msg.type === 'insert-demo-page') {
      await insertFullDemoPage();
    } else if (msg.type === 'scan') {
      scanCurrentSelection();
    } else if (msg.type === 'tag-selection') {
      tagCurrentSelection(msg.slug);
    }
  } catch (err) {
    figma.ui.postMessage({ type: 'error', message: err && err.message ? err.message : String(err) });
  }
};

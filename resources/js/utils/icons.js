// Map DB icon slugs and emojis to SVG icon names used by AppIcon
const emojiToName = {
  '🍽️': 'utensils', '🚗': 'car', '🏠': 'home-cat', '⚡': 'zap',
  '🎬': 'film', '🏥': 'heart', '🛍️': 'shopping-bag', '📚': 'book',
  '💆': 'smile', '🛡️': 'shield', '💼': 'briefcase', '💻': 'code',
  '📈': 'trending-up', '🏢': 'building', '🎁': 'gift', '🔄': 'repeat',
  '💳': 'credit-card', '👛': 'wallet', '💰': 'dollar',
}

// Slug names that map directly to AppIcon names
const slugNames = new Set([
  'utensils', 'car', 'home-cat', 'home', 'zap', 'film', 'heart',
  'shopping-bag', 'book', 'smile', 'shield', 'briefcase', 'code',
  'trending-up', 'building', 'gift', 'repeat', 'credit-card',
  'more-horizontal', 'wallet', 'dollar', 'tag', 'folder',
])

/**
 * Resolve an icon value (emoji or slug) to an AppIcon name string.
 * Returns a valid AppIcon name.
 */
export function resolveIcon(icon) {
  if (!icon) return 'folder'
  // Check emoji mapping
  if (emojiToName[icon]) return emojiToName[icon]
  // Already a valid slug
  if (slugNames.has(icon)) return icon
  // Unknown emoji — fallback
  if (/\P{ASCII}/u.test(icon)) return 'folder'
  return icon
}

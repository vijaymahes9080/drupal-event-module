// Special characters not allowed in text fields
const SPECIAL_CHAR_REGEX = /[^a-zA-Z0-9\s.,'-]/;

export function hasSpecialCharacters(value: string): boolean {
  return SPECIAL_CHAR_REGEX.test(value);
}

export function isValidEmail(email: string): boolean {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

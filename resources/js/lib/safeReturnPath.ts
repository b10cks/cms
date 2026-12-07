/**
 * Same-origin relative path for post-login redirects. Anything that is not a
 * single-slash path (protocol-relative `//host`, absolute URLs, empty) is `/`.
 * Browsers read a backslash as a slash and drop tabs and newlines from URLs,
 * so a path with either could still lead to another host.
 */
export function safeReturnPath(returnPath: unknown): string {
  return typeof returnPath === 'string' && /^\/(?![/\\])[^\\\u0000-\u001F\u007F]*$/.test(returnPath)
    ? returnPath
    : '/'
}

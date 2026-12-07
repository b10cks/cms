/**
 * Same-origin relative path for post-login redirects. Anything that is not a
 * single-slash path (protocol-relative `//host`, absolute URLs, empty) is `/`.
 * Browsers read a backslash as a slash and drop tabs and newlines from URLs,
 * so a path with either could still lead to another host.
 */
export function safeReturnPath(returnPath: unknown): string {
  if (typeof returnPath !== 'string' || !returnPath.startsWith('/') || returnPath.startsWith('//')) {
    return '/'
  }

  const unsafe = [...returnPath].some((char) => {
    const code = char.charCodeAt(0)

    return char === '\\' || code < 0x20 || code === 0x7f
  })

  return unsafe ? '/' : returnPath
}

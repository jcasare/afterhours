import * as WebBrowser from 'expo-web-browser'

/** Opens http(s) links in the in-app browser; anything else is ignored. */
export async function openLink(href: string) {
  if (!/^https?:\/\//i.test(href)) return
  await WebBrowser.openBrowserAsync(href, { presentationStyle: WebBrowser.WebBrowserPresentationStyle.PAGE_SHEET }).catch(() => undefined)
}

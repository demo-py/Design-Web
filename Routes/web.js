// Tính đường dẫn từ chính tệp này để dùng được từ mọi trang và thư mục con.
const siteRoot = new URL("../", document.currentScript.src);
const routes = {
  lesson: id => new URL("exercises/" + id + "/index.html", siteRoot).href,
  artwork: file => new URL("assets/images/" + file, siteRoot).href
};

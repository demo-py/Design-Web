const storageKey = "web-design.study-log.v1";
const get = id => document.getElementById(id);
const day = get("day");
const form = document.querySelector("form");
const lesson = get("lesson");
const titles = new Map(lessons.map(item => [item.id, item.title]));
let editing = null;
let entries = [];
let snapshot = null;

function load() {
  try {
    snapshot = localStorage.getItem(storageKey);
    const data = snapshot === null ? [] : JSON.parse(snapshot);
    if (!Array.isArray(data) || !data.every(item =>
      item && typeof item.day === "string" && typeof item.note === "string" &&
      typeof item.lesson === "string" && !validateSession(item, [])
    )) throw new Error("Invalid study log");
    entries = data;
  } catch {
    get("warning").textContent = "Không đọc được nhật ký. Kiểm tra dữ liệu và quyền lưu trữ của trình duyệt trước khi thử lại.";
    return false;
  }
  return true;
}

function save(next) {
  try {
    if (localStorage.getItem(storageKey) !== snapshot) {
      get("warning").textContent = "Nhật ký đã thay đổi ở thẻ khác. Tải lại trang để xem dữ liệu mới trước khi lưu.";
      return false;
    }
    const value = JSON.stringify(next);
    localStorage.setItem(storageKey, value);
    snapshot = value;
    entries = next;
    get("warning").textContent = "";
    return true;
  } catch {
    get("warning").textContent = "Không lưu được. Kiểm tra dung lượng và quyền lưu trữ của trình duyệt.";
    return false;
  }
}

function displayTime(value) {
  const hours = Math.floor(value / 60);
  return hours ? hours + " giờ " + value % 60 + " phút" : value + " phút";
}

function render() {
  const today = entries.filter(item => item.day === day.value)
    .sort((a, b) => a.start.localeCompare(b.start));
  get("total").textContent = displayTime(totalMinutes(today));
  get("entries").replaceChildren();
  get("empty").hidden = today.length > 0;
  for (const item of today) {
    const row = get("row").content.cloneNode(true);
    const title = row.querySelector(".title");
    title.textContent = titles.get(item.lesson) || "Bài đã lưu";
    if (titles.has(item.lesson)) title.href = routes.lesson(item.lesson);
    row.querySelector(".interval").textContent = item.start + " – " + item.end;
    row.querySelector(".note").textContent = item.note;
    row.querySelector(".edit").onclick = () => edit(item);
    row.querySelector(".delete").onclick = () => {
      if (!confirm("Xóa buổi học " + item.start + " – " + item.end + "?")) return;
      if (!save(entries.filter(entry => entry !== item))) return;
      if (editing === item) edit(null);
      render();
      get("feedback").textContent = "Đã xóa buổi học.";
    };
    get("entries").append(row);
  }
}

function edit(item, focus = true) {
  editing = item;
  form.reset();
  get("form-title").textContent = item ? "Sửa buổi học" : "Ghi giờ học";
  get("save").textContent = item ? "Lưu thay đổi" : "Lưu buổi học";
  get("cancel").hidden = !item;
  get("error").textContent = "";
  get("feedback").textContent = "";
  if (item) {
    for (const field of ["lesson", "start", "end", "note"]) get(field).value = item[field];
  }
  if (focus) lesson.focus();
}

form.addEventListener("submit", event => {
  event.preventDefault();
  if (!day.reportValidity()) return;
  const candidate = {
    day: day.value, lesson: lesson.value,
    start: get("start").value, end: get("end").value, note: get("note").value.trim()
  };
  const others = entries.filter(item => item !== editing);
  const error = validateSession(candidate, others);
  get("feedback").textContent = "";
  get("error").textContent = error;
  if (error || !save([...others, candidate])) return;
  edit(null, false);
  render();
  get("feedback").textContent = "Đã lưu buổi học " + candidate.start + " – " + candidate.end + ".";
});

const now = new Date();
day.valueAsDate = new Date(Date.UTC(now.getFullYear(), now.getMonth(), now.getDate()));
for (const [id, title] of titles) lesson.add(new Option(title, id));
day.addEventListener("change", () => {
  edit(null, false);
  render();
});
get("add").onclick = get("cancel").onclick = () => edit(null);
if (load()) {
  get("save").disabled = false;
  render();
  if (location.hash === "#new") lesson.focus();
}

const catalog = document.querySelector("#lessons");
const search = document.querySelector("#search");
const result = document.querySelector("#result");

function normalize(text) {
  return text.toLowerCase().normalize("NFD").replace(/\p{Mark}/gu, "").replaceAll("đ", "d");
}

function showLessons() {
  const query = normalize(search.value.trim());
  catalog.replaceChildren();
  lessons.forEach((lesson, index) => {
    if (!normalize(lesson.title + " " + lesson.description).includes(query)) return;
    const card = document.querySelector("#card").content.cloneNode(true);
    card.querySelector("a").href = routes.lesson(lesson.id);
    card.querySelector(".number").textContent = "Bài " + String(index + 1).padStart(2, "0");
    card.querySelector("img").src = routes.artwork(lesson.artwork);
    card.querySelector("h3").textContent = lesson.title;
    card.querySelector("p").textContent = lesson.description;
    catalog.append(card);
  });
  const count = catalog.childElementCount;
  result.classList.toggle("sr-only", count > 0);
  result.textContent = count ? count + " bài thực hành" : "Không tìm thấy bài phù hợp. Hãy thử từ khóa khác.";
}

search.addEventListener("input", showLessons);
showLessons();

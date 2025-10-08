// Author: Hoang Tran
// Modified by Hassan — Drag only (no hover), smooth easing & cursor feedback

// ===== CONFIG =====
var radius = 240; // how big of the radius
var autoRotate = true; // auto rotate or not
var rotateSpeed = -60; // unit: seconds/360 degrees
var imgWidth = 120; // width of images
var imgHeight = 170; // height of images

// ====== INITIAL SETUP ======
setTimeout(init, 1000);

var odrag = document.getElementById("drag-container");
var ospin = document.getElementById("spin-container");
var aImg = ospin.getElementsByTagName("img");
var aVid = ospin.getElementsByTagName("video");
var aEle = [...aImg, ...aVid];

ospin.style.width = imgWidth + "px";
ospin.style.height = imgHeight + "px";

var ground = document.getElementById("ground");
ground.style.width = radius * 3 + "px";
ground.style.height = radius * 3 + "px";

function init(delayTime) {
  for (var i = 0; i < aEle.length; i++) {
    aEle[i].style.transform =
      "rotateY(" + i * (360 / aEle.length) + "deg) translateZ(" + radius + "px)";
    aEle[i].style.transition = "transform 1s ease-out";
    aEle[i].style.transitionDelay = delayTime || (aEle.length - i) / 4 + "s";
  }
}

function applyTransform(obj) {
  if (tY > 180) tY = 180;
  if (tY < 0) tY = 0;
  obj.style.transform = "rotateX(" + -tY + "deg) rotateY(" + tX + "deg)";
}

function playSpin(yes) {
  ospin.style.animationPlayState = yes ? "running" : "paused";
}

var desX = 0,
  desY = 0,
  tX = 0,
  tY = 10;

// ===== AUTO SPIN =====
if (autoRotate) {
  var animationName = rotateSpeed > 0 ? "spin" : "spinRevert";
  ospin.style.animation = `${animationName} ${Math.abs(rotateSpeed)}s infinite linear`;
}

// ===== DRAG CONTROL =====
let isDragging = false;
odrag.style.cursor = "grab";

odrag.addEventListener("pointerdown", function (e) {
  e.preventDefault();
  clearInterval(odrag.timer);
  isDragging = true;
  odrag.style.cursor = "grabbing";
  playSpin(false);

  let sX = e.clientX,
    sY = e.clientY;

  function onMove(e) {
    if (!isDragging) return;
    let nX = e.clientX,
      nY = e.clientY;
    desX = nX - sX;
    desY = nY - sY;
    tX += desX * 0.1;
    tY += desY * 0.1;
    applyTransform(odrag);
    sX = nX;
    sY = nY;
  }

  function onUp() {
    isDragging = false;
    odrag.style.cursor = "grab";
    // inertia motion
    odrag.timer = setInterval(function () {
      desX *= 0.92;
      desY *= 0.92;
      tX += desX * 0.1;
      tY += desY * 0.1;
      applyTransform(odrag);
      if (Math.abs(desX) < 0.2 && Math.abs(desY) < 0.2) {
        clearInterval(odrag.timer);
        playSpin(true);
      }
    }, 16);

    document.removeEventListener("pointermove", onMove);
    document.removeEventListener("pointerup", onUp);
  }

  document.addEventListener("pointermove", onMove);
  document.addEventListener("pointerup", onUp);
});

// ===== ZOOM CONTROL =====
odrag.onwheel = function (e) {
  e.preventDefault();
  var d = e.wheelDelta / 20 || -e.deltaY / 20;
  radius += d;
 radius = Math.max(120, Math.min(1000, radius));

  init(1);
};

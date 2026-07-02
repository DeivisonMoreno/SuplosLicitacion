<template>
  <div class="particles-container" aria-hidden="true">
    <div
      v-for="n in count"
      :key="n"
      class="particle"
      :style="getStyle(n)"
    />
  </div>
</template>

<script setup lang="ts">
const count = 24

const getStyle = (n: number) => {
  const size = 2 + (Math.sin(n * 1.7) + 1) * 2.5
  const x = ((n * 37.5) % 100)
  const y = ((n * 63.2) % 100)
  const duration = 20 + (n % 5) * 15
  const delay = -((n * 7.3) % duration)
  const opacity = 0.15 + ((n % 4) / 10)
  const axis = n % 2 === 0 ? 'x' : 'y'

  return {
    width: `${size}px`,
    height: `${size}px`,
    left: `${x}%`,
    top: `${y}%`,
    opacity: String(opacity),
    animation: `particle-float-${axis} ${duration}s linear infinite`,
    animationDelay: `${delay}s`,
  }
}
</script>

<style>
.particles-container {
  position: fixed;
  inset: 0;
  pointer-events: none;
  z-index: 0;
  overflow: hidden;
}

.particle {
  position: absolute;
  border-radius: 50%;
  background: rgba(59, 130, 246, 0.9);
  box-shadow: 0 0 6px 1px rgba(59, 130, 246, 0.4), 0 0 12px 2px rgba(139, 92, 246, 0.2);
  will-change: transform;
}

@keyframes particle-float-x {
  0% { transform: translateX(-5vw); }
  100% { transform: translateX(105vw); }
}

@keyframes particle-float-y {
  0% { transform: translateY(-5vh); }
  100% { transform: translateY(105vh); }
}
</style>

const points = Array.from(document.querySelectorAll('.area-map-point'))
const coordinates = points.map((point) => [Number(point.dataset.mapLon), Number(point.dataset.mapLat)])

function axis(values, minSpan) {
    const low = Math.min(...values)
    const high = Math.max(...values)
    const center = (low + high) / 2
    const span = Math.max(high - low, minSpan)
    return (value) => 50 + 68 * (value - center) / span
}

if (coordinates.length) {
    const east = axis(coordinates.map(([lon]) => lon), 0.1)
    const north = axis(coordinates.map(([, lat]) => lat), 0.06)
    points.forEach((point, index) => {
        point.style.left = east(coordinates[index][0]) + '%'
        point.style.top = (100 - north(coordinates[index][1])) + '%'
    })
}

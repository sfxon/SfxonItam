import { createApp } from 'vue'
import App from './NumberRangeEditor.vue'

const el = document.getElementById('sfxonitamnumberrangeeditor')
const entityDefinitions = JSON.parse(el.dataset.entityDefinitions || '{}')
const customFields = JSON.parse(el.dataset.customFields || '[]')

const app = createApp(App, {
    entityDefinitions,
    customFields,
})
app.mount('#sfxonitamnumberrangeeditor')

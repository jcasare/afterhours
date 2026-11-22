import { ImageManipulator, SaveFormat } from 'expo-image-manipulator'
import * as ImagePicker from 'expo-image-picker'

const MAX_EDGE = 2048

export type PickedImage = { uri: string; width: number; height: number }

/** Downscales on the phone and re-saves as JPEG, which also converts iPhone HEIC. Saves data on slow networks. */
export async function prepareImage({ uri, width, height }: PickedImage) {
  const context = ImageManipulator.manipulate(uri)
  if (Math.max(width, height) > MAX_EDGE) {
    context.resize(width >= height ? { width: MAX_EDGE } : { height: MAX_EDGE })
  }

  const image = await context.renderAsync()
  const saved = await image.saveAsync({ format: SaveFormat.JPEG, compress: 0.82 })

  return { uri: saved.uri, name: 'photo.jpg', type: 'image/jpeg' }
}

export async function pickImages(source: 'library' | 'camera', limit: number, square = false): Promise<PickedImage[]> {
  const options: ImagePicker.ImagePickerOptions = {
    mediaTypes: ['images'],
    quality: 1,
    allowsMultipleSelection: source === 'library' && limit > 1,
    selectionLimit: limit,
    allowsEditing: square,
    aspect: square ? [1, 1] : undefined,
  }

  if (source === 'camera') {
    const permission = await ImagePicker.requestCameraPermissionsAsync()
    if (!permission.granted) return []
  }

  const result = source === 'camera' ? await ImagePicker.launchCameraAsync(options) : await ImagePicker.launchImageLibraryAsync(options)

  return result.canceled ? [] : result.assets.slice(0, limit).map(({ uri, width, height }) => ({ uri, width, height }))
}

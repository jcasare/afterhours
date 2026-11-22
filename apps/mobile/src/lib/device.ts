import * as Device from 'expo-device'

export const deviceName = Device.deviceName ?? Device.modelName ?? 'Phone'

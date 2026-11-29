import { Text } from '@chakra-ui/react'
import { DISCLAIMER } from '../../constants/status'

function Disclaimer(props) {
  return (
    <Text fontSize="xs" color="fg.subtle" maxW="440px" {...props}>
      {DISCLAIMER}
    </Text>
  )
}

export default Disclaimer

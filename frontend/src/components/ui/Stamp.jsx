import { Box } from '@chakra-ui/react'

function Stamp({ status, label, size = 'sm', animate = false }) {
  const large = size === 'lg'
  return (
    <Box
      as="span"
      display="inline-block"
      title={label}
      border={large ? '2.5px solid' : '2px solid'}
      borderColor={`status.${status}`}
      color={`status.${status}`}
      borderRadius="2px"
      px={large ? 3 : 2}
      py={large ? 1 : '1px'}
      fontFamily="mono"
      fontWeight={600}
      fontSize={large ? 'md' : '11px'}
      letterSpacing="0.12em"
      lineHeight="1.35"
      textTransform="uppercase"
      textAlign="center"
      maxW={large ? '100%' : '170px'}
      transform="rotate(-3deg)"
      animation={animate ? 'stampIn 0.45s cubic-bezier(0.2, 0.9, 0.3, 1.2) 0.15s both' : undefined}
    >
      {label}
    </Box>
  )
}

export default Stamp

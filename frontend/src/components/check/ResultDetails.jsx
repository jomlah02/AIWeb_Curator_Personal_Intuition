import { useState } from 'react'
import { Box, Collapse, HStack, Text, VStack } from '@chakra-ui/react'

export function ActionList({ actions }) {
  return (
    <VStack as="ol" listStyleType="none" align="stretch" spacing={0}>
      {actions.map((action, index) => (
        <HStack
          as="li"
          key={action}
          align="baseline"
          spacing={4}
          py={3}
          borderTop={index === 0 ? 'none' : '1px dashed'}
          borderColor="border.soft"
        >
          <Text fontFamily="mono" fontSize="sm" color="fg.subtle" flexShrink={0}>
            {String(index + 1).padStart(2, '0')}
          </Text>
          <Text>{action}</Text>
        </HStack>
      ))}
    </VStack>
  )
}

export function WasteTip({ judul = 'Biar tidak terbuang', children }) {
  return (
    <Box borderLeft="3px solid" borderColor="brand" borderRadius={0} pl={4} py={1}>
      <Text textStyle="mono" fontSize="10px" color="brand" mb={1}>
        {judul}
      </Text>
      <Box fontFamily="heading" fontStyle="italic" fontSize="md" color="fg.muted" lineHeight="1.5">
        {children}
      </Box>
    </Box>
  )
}

export function Bagian({ judul, children }) {
  return (
    <Box>
      <Text textStyle="mono" color="fg.muted" mb={1}>
        {judul}
      </Text>
      {children}
    </Box>
  )
}

export function DetailLipat({ judulBuka = '+ Kenapa begini?', judulTutup = '− Tutup penjelasan', children }) {
  const [open, setOpen] = useState(false)
  return (
    <Box>
      <Box
        as="button"
        type="button"
        onClick={() => setOpen((v) => !v)}
        aria-expanded={open}
        textStyle="mono"
        color="fg.muted"
        _hover={{ color: 'fg' }}
      >
        {open ? judulTutup : judulBuka}
      </Box>
      <Collapse in={open} animateOpacity>
        <VStack align="stretch" spacing={4} mt={3} fontSize="sm" color="fg.muted">
          {children}
        </VStack>
      </Collapse>
    </Box>
  )
}
